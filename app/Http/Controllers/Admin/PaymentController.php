<?php
declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Models\Payment; use Illuminate\Http\Request;
use App\Enums\PaymentStatusEnum;
use Illuminate\Contracts\View\View;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\Foundation\Application;

final class PaymentController extends Controller
{
    public string $module = 'payments';

    public function index(Request $request): View|Factory|Application
    {
        $outgoingPayments = Payment::query()
            ->select([
                'id',
                'beneficiary_account_id',
                'amount',
                'currency',
                'status',
                'ifx_status',
                'type',
                'created_at',
            ])
            ->where('type', 'PAYOUT')
            ->with([
                'beneficiaryAccount' => static function ($query) {
                    $query->select('id', 'beneficiary_id', 'account_number', 'iban');
                },
                'beneficiaryAccount.beneficiary' => static function ($query) {
                    $query->select('id', 'name', 'provider');
                },
            ])
            ->orderByDesc('id')
            ->get();

        $incomingPayments = Payment::query()
            ->select([
                'id',
                'beneficiary_account_id',
                'amount',
                'currency',
                'status',
                'ifx_status',
                'type',
                'created_at',
            ])
            ->where('type', 'PAYIN')
            ->with([
                'beneficiaryAccount' => static function ($query) {
                    $query->select('id', 'beneficiary_id', 'account_number', 'iban');
                },
                'beneficiaryAccount.beneficiary' => static function ($query) {
                    $query->select('id', 'name', 'provider');
                },
            ])
            ->orderByDesc('id')
            ->get();

        return $this->view('admin.views.bank.' . $this->module . '.index', [
            'outgoingPayments' => $outgoingPayments,
            'incomingPayments' => $incomingPayments,
        ]);
    }

    /**
     * 2) Форма редактирования Payment.
     * Меняем только поля Payment, а не бенефициара.
     */
    public function edit(Payment $payment): View|Factory|Application
    {
        $payment->load([
            'magmaPaymentRequest',
            'beneficiaryAccount.beneficiary',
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

        return redirect()
            ->route('admin.' . $this->module . '.edit', $payment);
    }


//    /**
//     * 3) Аппрув платежа и отправка в IFX.
//     */
//    public function approve(
//        Payment $payment,
//        ApprovePaymentUseCase $useCase
//    ): RedirectResponse {
//        // Разрешаем аппрувить только ON_REVIEW
//        if ($payment->status !== PaymentStatusEnum::ON_REVIEW->value) {
//            $this->notify()->addError('Платёж нельзя отправить в IFX в текущем статусе.');
//
//            return redirect()
//                ->route('admin.views.bank.' . $this->module . '.show', $payment);
//        }
//
//        try {
//            $useCase->execute($payment->id);
//
//            $this->notify()->addSuccess('Платёж отправлен в IFX на создание.');
//
//            return redirect()
//                ->route('admin.views.bank.' . $this->module . '.show', $payment);
//        } catch (\Throwable $e) {
//            report($e);
//
//            $this->notify()->addError('Не удалось отправить платёж в IFX: ' . $e->getMessage());
//
//            return redirect()
//                ->route('admin.views.bank.' . $this->module . '.show', $payment);
//        }
//    }
}
