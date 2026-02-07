<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use App\Services\PaymentProviderFactory;

final readonly class UpdatePaymentStatusUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {
    }

    /**
     * Обновить статус одного платежа на основе данных из банка.
     */
    public function execute(Payment $payment): void
    {
        if (empty($payment->external_payment_id)) {
            Log::warning('UpdatePaymentStatusUseCase called without external_payment_id', [
                'payment_id' => $payment->id,
            ]);

            return;
        }

        // Получаем провайдера для этого платежа
        $provider = $this->providerFactory->forPayment($payment->provider);

        try {
            $bankStatus = $provider->getPaymentStatus($payment->external_payment_id);
        } catch (Throwable $e) {
            report($e->getMessage());

            return;
        }

        $payment->loadMissing('magmaPaymentRequest');

        $localStatus = $provider->mapBankStatusToLocal($bankStatus, $payment->status);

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
}
