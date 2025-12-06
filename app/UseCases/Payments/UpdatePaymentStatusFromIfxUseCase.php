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

        try {
            $ibanqPayment = $this->ibanq->viewPayment($payment->ifx_payment_id);
        } catch (\Throwable $e) {
            Log::error('Failed to fetch payment status from IFX', [
                'payment_id'      => $payment->id,
                'ifx_payment_id'  => $payment->ifx_payment_id,
                'exception_class' => $e::class,
                'message'         => $e->getMessage(),
            ]);

            return;
        }

        $ifxStatus = $ibanqPayment->status;

        $localStatus = $this->mapIfxStatusToLocal($ifxStatus, $payment->status);

        // если статус фактически не изменился — можно ничего не делать
        if ($payment->ifx_status === $ifxStatus && $payment->status === $localStatus) {
            return;
        }

        $payment->ifx_status = $ifxStatus;
        $payment->status = $localStatus;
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
        $ifxStatus = strtolower($ifxStatus);

        return match ($ifxStatus) {
            'completed', 'executed', 'approved' => PaymentStatusEnum::COMPLETED->value,
            'failed', 'rejected', 'cancelled'  => PaymentStatusEnum::FAILED->value,
            default                            => $currentLocalStatus,
        };
    }
}
