<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use App\Models\Payment;
use App\Services\PaymentProviderFactory;

final readonly class UpdatePaymentStatusUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    )
    {
    }

    public function execute(Payment $payment): void
    {
        if (empty($payment->external_payment_id)) {
            return;
        }

        $provider = $this->providerFactory->forPayment($payment->provider);

        try {
            $bankStatus = $provider->getPaymentStatus($payment->external_payment_id);
        } catch (Throwable $e) {
            return;
        }

        $payment->loadMissing('magmaPaymentRequest');

        $localStatus = $provider->mapBankStatusToLocal($bankStatus, $payment->status);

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
