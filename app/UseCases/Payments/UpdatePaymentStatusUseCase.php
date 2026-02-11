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

    public function execute(Payment $payment): void
    {
        Log::info('UpdatePaymentStatusUseCase started', [
            'payment_id' => $payment->id,
            'current_status' => $payment->status,
            'current_bank_status' => $payment->bank_status,
            'external_payment_id' => $payment->external_payment_id,
            'provider' => $payment->provider,
        ]);

        if (empty($payment->external_payment_id)) {
            Log::warning('Payment has no external_payment_id', [
                'payment_id' => $payment->id,
            ]);

            return;
        }

        $provider = $this->providerFactory->forPayment($payment->provider);

        try {
            $bankStatus = $provider->getPaymentStatus($payment->external_payment_id);

            Log::info('Bank status received', [
                'payment_id' => $payment->id,
                'bank_status_from_provider' => $bankStatus,
            ]);

        } catch (Throwable $e) {

            Log::error('Error while fetching bank status', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return;
        }

        $payment->loadMissing('magmaPaymentRequest');

        $localStatus = $provider->mapBankStatusToLocal($bankStatus, $payment->status);

        Log::info('Mapped bank status to local', [
            'payment_id' => $payment->id,
            'bank_status' => $bankStatus,
            'old_local_status' => $payment->status,
            'mapped_local_status' => $localStatus,
        ]);

        if ($payment->bank_status === $bankStatus && $payment->status === $localStatus) {

            Log::info('Status unchanged, skipping update', [
                'payment_id' => $payment->id,
            ]);

            return;
        }

        $payment->bank_status = $bankStatus;
        $payment->status = $localStatus;

        $saved = $payment->save();

        Log::info('Payment save result', [
            'payment_id' => $payment->id,
            'saved' => $saved,
            'new_status' => $payment->status,
            'new_bank_status' => $payment->bank_status,
            'dirty_attributes' => $payment->getDirty(),
        ]);

        if ($payment->magmaPaymentRequest) {

            $oldRequestStatus = $payment->magmaPaymentRequest->status;

            $payment->magmaPaymentRequest->status = $localStatus;
            $requestSaved = $payment->magmaPaymentRequest->save();

            Log::info('MagmaPaymentRequest updated', [
                'payment_id' => $payment->id,
                'magma_request_id' => $payment->magmaPaymentRequest->id,
                'old_status' => $oldRequestStatus,
                'new_status' => $localStatus,
                'saved' => $requestSaved,
            ]);

        } else {
            Log::warning('MagmaPaymentRequest relation missing', [
                'payment_id' => $payment->id,
            ]);
        }

        Log::info('UpdatePaymentStatusUseCase finished', [
            'payment_id' => $payment->id,
        ]);
    }
}
