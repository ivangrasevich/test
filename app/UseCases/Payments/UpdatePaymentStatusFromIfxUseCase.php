<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\Log;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;

final readonly class UpdatePaymentStatusFromIfxUseCase
{
    public function __construct(
        private IbanqHttpRepositoryInterface $ibanq,
    ) {
    }

    /**
     * Обновить статус одного платежа на основе данных из IFX.
     */
    public function execute(Payment $payment): void
    {
        if (empty($payment->ifx_payment_id)) {
            Log::warning('UpdatePaymentStatusFromIfxUseCase called without ifx_payment_id', [
                'payment_id' => $payment->id,
            ]);

            return;
        }

//        try {
            // предположим, что репозиторий умеет возвращать DTO со статусом IFX
            $ibanqPayment = $this->ibanq->viewPayment($payment->ifx_payment_id);

        dd($ibanqPayment);
//        } catch (\Throwable $e) {
//            Log::error('Failed to fetch payment status from IFX', [
//                'payment_id'      => $payment->id,
//                'ifx_payment_id'  => $payment->ifx_payment_id,
//                'exception_class' => $e::class,
//                'message'         => $e->getMessage(),
//            ]);
//
//            return;
//        }

        // допустим, у DTO есть поле status (строка) и, возможно, дополнительные данные
        $ifxStatus = $ibanqPayment->status ?? null;

        if ($ifxStatus === null) {
            Log::warning('Empty IFX status received', [
                'payment_id'     => $payment->id,
                'ifx_payment_id' => $payment->ifx_payment_id,
            ]);

            return;
        }

        $localStatus = $this->mapIfxStatusToLocal($ifxStatus, $payment->status);

        // если статус фактически не изменился — можно ничего не делать
        if ($payment->ifx_status === $ifxStatus && $payment->status === $localStatus) {
            return;
        }

        $payment->ifx_status = $ifxStatus;
        $payment->status = $localStatus;

        // при желании можно ещё сохранить какие-то доп. поля из $ibanqPayment

        $payment->save();

        Log::info('Payment status updated from IFX', [
            'payment_id'     => $payment->id,
            'ifx_payment_id' => $payment->ifx_payment_id,
            'ifx_status'     => $ifxStatus,
            'local_status'   => $localStatus,
        ]);
    }

    /**
     * Карта соответствия статусов IFX -> наших PaymentStatusEnum.
     * Подстрой под реальные статусы IFX, когда будешь интегрировать.
     */
    private function mapIfxStatusToLocal(string $ifxStatus, string $currentLocalStatus): string
    {
        $ifxStatus = strtoupper($ifxStatus);

        return match ($ifxStatus) {
            'COMPLETED', 'EXECUTED', 'SETTLED' => PaymentStatusEnum::COMPLETED->value,
            'FAILED', 'REJECTED', 'CANCELLED'  => PaymentStatusEnum::FAILED->value,
            default                            => $currentLocalStatus, // например, SENT_TO_IFX / PROCESSING
        };
    }
}
