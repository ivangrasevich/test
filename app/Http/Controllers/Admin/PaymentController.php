<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use Throwable;
use App\Models\Payment;
use Illuminate\Http\Request;
use App\Enums\PaymentStatusEnum;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use App\DTOs\Payment\UpdateBeneficiaryDataDTO;
use App\UseCases\Payments\ApprovePaymentUseCase;
use Illuminate\Contracts\Foundation\Application;
use App\DTOs\Payment\UpdateBeneficiaryAccountDataDTO;
use App\Http\Requests\Payment\UpdateBeneficiaryRequest;
use App\UseCases\Payments\UpdateBeneficiaryDataUseCase;
use App\Http\Requests\Payment\UpdateBeneficiaryAccountRequest;
use App\UseCases\Payments\UpdateBeneficiaryAccountDataUseCase;

final class PaymentController extends Controller
{
    public string $module = 'payments';

    public function index(Request $request): View|Factory|Application
    {
        $group = $request->get('group', 'review');

        $groupStatusesEnum = $group === 'processed'
            ? PaymentStatusEnum::processedStatuses()
            : PaymentStatusEnum::reviewStatuses();

        $groupStatusValues = array_map(
            static fn(PaymentStatusEnum $s) => $s->value,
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
        ];

        $payments = Payment::query()
            ->with([
                'beneficiaryAccount' => static function ($q) {
                    $q->select('id', 'beneficiary_id', 'iban');
                },
                'beneficiaryAccount.beneficiary' => static function ($q) {
                    $q->select('id', 'name', 'provider');
                },
            ])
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
    ): RedirectResponse
    {
        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            $this->notify()->addError('Allowed to change only on on_review status.');

            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withInput();
        }

        try {
            $useCase->execute($payment, UpdateBeneficiaryDataDTO::from($request->validated()));

            $this->notify()->addSuccess('Beneficiary data updated and synced with IFX.');
        } catch (Throwable $e) {
            report($e);

            $this->notify()->addError('Failed to update beneficiary data.');

            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withInput();
        }

        return redirect()->route('admin.payments.edit', $payment);
    }

    public function updateBeneficiaryAccount(
        UpdateBeneficiaryAccountRequest $request,
        Payment $payment,
        UpdateBeneficiaryAccountDataUseCase $useCase
    ): RedirectResponse
    {
        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            $this->notify()->addError('Allowed to change only on on_review status.');

            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withInput();
        }

        try {
            $useCase->execute($payment, UpdateBeneficiaryAccountDataDTO::from($request->validated()));

            $this->notify()->addSuccess('Beneficiary account updated and synced with IFX.');
        } catch (Throwable $e) {
            report($e);

            $this->notify()->addError('Failed to update beneficiary account.');

            return redirect()
                ->route('admin.payments.edit', $payment)
                ->withInput();
        }

        return redirect()->route('admin.payments.edit', $payment);
    }

    public function approve(
        Payment $payment,
        ApprovePaymentUseCase $useCase
    ): RedirectResponse
    {
        try {
            $useCase->execute($payment->id, (int) Auth::id());

            $this->notify()->addSuccess('Payment has been created on IFX');
        } catch (Throwable $e) {
            report($e);

            $this->notify()->addError(
                'Something went wrong: ' . $e->getMessage()
            );
        }

        return redirect()->route('admin.payments.index', $payment);
    }

    public function cancel(Payment $payment): RedirectResponse
    {
        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
            $this->notify()->addError('Payment can only be cancelled in ON_REVIEW status.');

            return redirect()
                ->route('admin.' . $this->module . '.index', $payment);
        }

        $payment->status = PaymentStatusEnum::CANCELLED->value;
        $payment->save();

        $this->notify()->addSuccess('Payment has been cancelled.');

        return redirect()->route('admin.' . $this->module . '.index', $payment);
    }
}
