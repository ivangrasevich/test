<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Throwable;
use App\Models\User;
use App\Models\Payment;
use Illuminate\Http\Request;
use App\Enums\PaymentStatusEnum;
use App\Services\BankAccessService;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use App\DTOs\Payment\UpdateBeneficiaryDataDTO;
use App\UseCases\Payments\UpdatePaymentUseCase;
use App\UseCases\Payments\ApprovePaymentUseCase;
use Illuminate\Contracts\Foundation\Application;
use App\DTOs\Payment\UpdateBeneficiaryAccountDataDTO;
use App\Http\Requests\Payment\UpdateBeneficiaryRequest;
use App\UseCases\Payments\UpdateBeneficiaryDataUseCase;
use App\UseCases\Payments\RetryAccountValidationUseCase;
use App\Http\Requests\Payment\UpdateBeneficiaryAccountRequest;

final class PaymentController extends Controller
{
    public string $module = 'payments';

    public function __construct(private readonly BankAccessService $bankAccessService) {}

    public function index(Request $request): View|Factory|Application
    {
        $group = $request->get('group', 'review');

        $groupStatusesEnum = $group === 'processed'
            ? PaymentStatusEnum::processedStatuses()
            : PaymentStatusEnum::reviewStatuses();

        $groupStatusValues = array_map(
            static fn (PaymentStatusEnum $s) => $s->value,
            $groupStatusesEnum
        );

        $statusFilter = $request->get('status');
        if (!in_array($statusFilter, $groupStatusValues, true)) {
            $statusFilter = null;
        }

        $filters = [
            'status' => $statusFilter,
            'beneficiary_name' => $request->get('beneficiary_name'),
            'iban' => $request->get('iban'),
            'account_number' => $request->get('account_number'),
            'transaction_id' => $request->get('transaction_id'),
        ];

        $payments = Payment::query()
            ->with([
                'beneficiaryAccount' => static function ($q) {
                    $q->select('id', 'beneficiary_id', 'iban', 'account_number');
                },
                'beneficiaryAccount.beneficiary' => static function ($q) {
                    $q->select('id', 'name', 'provider');
                },
                'magmaPaymentRequest' => static function ($q) {
                    $q->select('id', 'transaction_id');
                },
            ])
            ->forUser($this->webUser())
            ->whereIn('status', $groupStatusValues)
            ->filterRequest($filters)
            ->orderByDesc('created_at')
            ->simplePaginate(50)
            ->appends($request->query());

        return $this->view('admin.views.bank.' . $this->module . '.index', [
            'payments' => $payments,
            'statuses' => PaymentStatusEnum::cases(),
            'filters' => $filters,
            'group' => $group,
            'groupStatuses' => $groupStatusesEnum,
        ]);
    }

    public function edit(Payment $payment): View|Factory|Application
    {
        abort_if(!$this->bankAccessService->canAccessPayment($this->webUser(), $payment), 403);

        $payment->load([
            'magmaPaymentRequest',
            'beneficiaryAccount.beneficiary.addresses',
            'approvedBy',
        ]);

        return $this->view('admin.views.bank.' . $this->module . '.edit', [
            'payment' => $payment,
        ]);
    }

    public function updateBeneficiary(
        UpdateBeneficiaryRequest $request,
        Payment $payment,
        UpdateBeneficiaryDataUseCase $useCase
    ): RedirectResponse {
        abort_if(!$this->bankAccessService->canAccessPayment($this->webUser(), $payment), 403);

        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withErrors(['general' => 'Allowed to change only on on_review status.']);
        }

        try {
            $useCase->execute($payment, UpdateBeneficiaryDataDTO::from($request->validated()));
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withErrors(['general' => $e->getMessage()]);
        }

        return redirect()->route('admin.payments.edit', $payment);
    }

    public function updatePaymentData(
        UpdateBeneficiaryAccountRequest $request,
        Payment $payment,
        UpdatePaymentUseCase $useCase
    ): RedirectResponse {
        abort_if(!$this->bankAccessService->canAccessPayment($this->webUser(), $payment), 403);

        $allowedStatuses = [
            PaymentStatusEnum::ON_REVIEW->value,
            PaymentStatusEnum::BANK_ERROR->value,
        ];

        if (!in_array($payment->status, $allowedStatuses, true)) {
            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withErrors([
                    'general' => 'Changes are allowed only for payments on review or with a bank error.',
                ]);
        }

        try {
            $useCase->execute($payment, UpdateBeneficiaryAccountDataDTO::from($request->validated()));
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withErrors(['general' => $e->getMessage()]);
        }

        session()->flash('general_success', 'Payment data updated successfully.');

        return redirect()->route('admin.payments.edit', $payment);
    }

    public function retryValidation(
        Payment $payment,
        RetryAccountValidationUseCase $useCase
    ): RedirectResponse {
        abort_if(!$this->bankAccessService->canAccessPayment($this->webUser(), $payment), 403);

        try {
            $useCase->execute($payment);
        } catch (Throwable $e) {
            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withErrors(['general' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.payments.edit', $payment)
            ->with('success', 'Account validation passed. Payment moved to ON_REVIEW.');
    }

    public function bulkApprove(Request $request, ApprovePaymentUseCase $useCase): RedirectResponse
    {
        $ids = (array) $request->input('payment_ids', []);

        if (empty($ids)) {
            return redirect()
                ->route('admin.payments.index', $request->only(['group', 'status', 'beneficiary_name', 'iban', 'account_number', 'transaction_id']))
                ->withErrors(['general' => 'Select at least one payment.']);

        }
        $user = $this->webUser();
        $userId = $user->id;

        $payments = Payment::query()
            ->forUser($user)
            ->whereIn('id', $ids)
            ->get(['id', 'status']);

        foreach ($payments as $payment) {
            /** @var Payment $payment */
            if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
                continue;
            }

            try {
                $useCase->execute($payment->id, $userId);
            } catch (Throwable $e) {
                return redirect()
                    ->route('admin.payments.index', $request->only(['group', 'status', 'beneficiary_name', 'iban', 'account_number', 'transaction_id']))
                    ->withErrors(['general' => $e->getMessage()]);
            }
        }

        return redirect()
            ->route('admin.payments.index', $request->only(['group', 'status', 'beneficiary_name', 'iban', 'account_number', 'transaction_id']));
    }

    public function markAsFailed(Payment $payment): RedirectResponse
    {
        abort_if(!$this->bankAccessService->canAccessPayment($this->webUser(), $payment), 403);

        if (!PaymentStatusEnum::from($payment->status)->isMarkableAsFailed()) {
            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withErrors(['general' => 'Payment can only be marked as failed when it is on review.']);
        }

        $payment->status = PaymentStatusEnum::FAILED->value;
        $payment->approved_by_id = $this->webUser()->id;
        $payment->approved_at = now();
        $payment->save();

        return redirect()
            ->route('admin.payments.edit', $payment)
            ->with('success', 'Payment has been marked as failed.');
    }

    public function bulkCancel(Request $request): RedirectResponse
    {
        $ids = (array) $request->input('payment_ids', []);
        if (empty($ids)) {
            return redirect()
                ->route('admin.payments.index', $request->only(['group', 'status', 'beneficiary_name', 'iban', 'account_number', 'transaction_id']))
                ->withErrors(['general' => 'Select at least one payment.']);
        }

        $user = $this->webUser();
        $userId = $user->id;
        Payment::query()
            ->forUser($user)
            ->whereIn('id', $ids)
            ->where('status', PaymentStatusEnum::ON_REVIEW->value)
            ->chunkById(100, function ($payments) use ($userId) {
                foreach ($payments as $payment) {
                    $payment->status = PaymentStatusEnum::CANCELLED->value;
                    $payment->approved_by_id = $userId;
                    $payment->approved_at = now();
                    $payment->save();
                }
            });

        return redirect()
            ->route('admin.payments.index', $request->only(['group', 'status', 'beneficiary_name', 'iban', 'account_number', 'transaction_id']));
    }

    private function webUser(): User
    {
        $user = Auth::guard('web')->user();

        if (!$user instanceof User) {
            abort(401);
        }

        return $user;
    }
}
