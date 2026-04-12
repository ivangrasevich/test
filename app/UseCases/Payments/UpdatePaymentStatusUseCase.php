<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use App\Models\Payment;
use App\Exceptions\BusinessException;
use App\Services\PaymentProviderFactory;

final readonly class UpdatePaymentStatusUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {
    }

    public function execute(Payment $payment): void
    {
        $externalId = $payment->external_payment_id;

        if ($externalId === null || $externalId === '') {
            return;
        }

        $payment->loadMissing('client');

        if ($payment->client === null) {
            throw new BusinessException("Payment [{$payment->id}] has no associated client.");
        }

        $provider = $this->providerFactory->forClient($payment->client, $payment->provider);

        try {
            $bankStatus = $provider->getPaymentStatus($externalId);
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
