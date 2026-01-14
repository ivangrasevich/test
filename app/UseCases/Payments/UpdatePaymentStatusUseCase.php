<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\Log;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;

final readonly class UpdatePaymentStatusUseCase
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
        if (empty($payment->external_payment_id)) {
            Log::warning('UpdatePaymentStatusFromIfxUseCase called without external_payment_id', [
                'payment_id' => $payment->id,
            ]);

            return;
        }

        try {
            $ibanqPayment = $this->ibanq->viewPayment($payment->external_payment_id);
        } catch (\Throwable $e) {
            report($e->getMessage());

            return;
        }
        $payment->loadMissing('magmaPaymentRequest');
        $bankStatus = $ibanqPayment->status;

        $localStatus = $this->mapIfxStatusToLocal($bankStatus, $payment->status);

        // если статус фактически не изменился — можно ничего не делать
        if ($payment->bank_status === $bankStatus && $payment->status === $localStatus) {
            return;
        }

        $payment->bank_status = $bankStatus;
        $payment->status = $localStatus;
        $payment->save();

        $payment->magmaPaymentRequest->status = $localStatus;
        $payment->magmaPaymentRequest->save();
    }

    /**
     * Карта соответствия статусов bank -> наших PaymentStatusEnum.
     * Подстрой под реальные статусы bank, когда будешь интегрировать.
     */
    private function mapIfxStatusToLocal(string $bankStatus, string $currentLocalStatus): string
    {
        $bankStatus = strtolower($bankStatus);

        return match ($bankStatus) {
            'completed', 'executed', 'approved', 'sent' => PaymentStatusEnum::COMPLETED->value,
            'failed', 'rejected' => PaymentStatusEnum::FAILED->value,
            'cancelled' => PaymentStatusEnum::CANCELLED->value,
            default => $currentLocalStatus,
        };
    }
}
