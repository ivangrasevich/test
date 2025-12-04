<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Payment;
use Illuminate\Http\Request;
use App\Enums\PaymentStatusEnum; use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use App\UseCases\Payments\ApprovePaymentUseCase;
use Illuminate\Contracts\Foundation\Application;
use App\Http\Requests\Payment\UpdatePaymentRequest;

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
            static fn (PaymentStatusEnum $s) => $s->value,
            $groupStatusesEnum
        );

        $statusFilter = $request->get('status');
        if (!in_array($statusFilter, $groupStatusValues, true)) {
            $statusFilter = null;
        }

        $filters = [
            'status'           => $statusFilter,
            'beneficiary_name' => $request->get('beneficiary_name'),
            'iban'             => $request->get('iban'),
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
            ->simplePaginate(1)
            ->appends($request->query());

        return $this->view('admin.views.bank.' . $this->module . '.index', [
            'payments'       => $payments,
            'statuses'       => PaymentStatusEnum::cases(),
            'filters'        => $filters,
            'group'          => $group,
            'groupStatuses'  => $groupStatusesEnum,
        ]);
    }

    public function edit(Payment $payment): View|Factory|Application
    {
        $payment->load([
            'magmaPaymentRequest',
            'beneficiaryAccount.beneficiary',
            'approvedBy',
        ]);

        return $this->view('admin.views.bank.' . $this->module . '.edit', [
            'payment' => $payment,
        ]);
    }

    /**
     * 2) Обновление Payment.
     */
    public function update(UpdatePaymentRequest $request, Payment $payment): RedirectResponse
    {
        $forbiddenStatuses = [
            PaymentStatusEnum::ON_REVIEW->value,
            PaymentStatusEnum::FAILED->value,
        ];

        if (in_array($payment->status, $forbiddenStatuses, true)) {
            $this->notify()->addError('Payment cannot be edited in the current status.');

            return redirect()
                ->route('admin.' . $this->module . '.edit', $payment);
        }

        $data = $request->validated();

        if (array_key_exists('amount', $data)) {
            $data['amount'] = (int) round(((float) $data['amount']) * 100);
        }

        $payment->fill($data);
        $payment->save();

        $this->notify()->addUpdated($this->module);

        return redirect()->route('admin.' . $this->module . '.edit', $payment);
    }

    public function approve(
        Payment $payment,
        ApprovePaymentUseCase $useCase
    ): RedirectResponse {
        try {
            $useCase->execute($payment->id, (int) Auth::id());

            $this->notify()->addSuccess('Payment has been created on IFX');
        } catch (\Throwable $e) {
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
