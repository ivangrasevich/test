<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use App\Exceptions\BusinessException;
use App\Services\PaymentProviderFactory;

final readonly class UpdatePaymentStatusUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {}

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
            // Transient bank error — skip this payment, SyncPaymentStatusesCommand will retry next run.
            report($e);

            return;
        }

        $payment->loadMissing('magmaPaymentRequest');

        if ($payment->magmaPaymentRequest === null) {
            throw new BusinessException("Payment [{$payment->id}] has no associated magma payment request.");
        }

        $localStatus = $provider->mapBankStatusToLocal($bankStatus, $payment->status);

        if ($payment->bank_status === $bankStatus && $payment->status === $localStatus) {
            return;
        }

        // Save both payment and its linked request atomically so their statuses
        // cannot diverge if one write succeeds and the other fails.
        DB::transaction(function () use ($payment, $bankStatus, $localStatus): void {
            $payment->bank_status = $bankStatus;
            $payment->status = $localStatus;
            $payment->save();

            $payment->magmaPaymentRequest->status = $localStatus;
            $payment->magmaPaymentRequest->save();
        });
    }
}
