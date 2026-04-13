<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use App\HttpRepositories\Magma\MagmaHttpRepositoryInterface;
use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;

final class PaymentObserver
{
    public function updated(Payment $payment): void
    {
        if (!$payment->wasChanged('status')) {
            return;
        }

        $newStatus = PaymentStatusEnum::tryFrom($payment->status);

        if (!$newStatus || !$newStatus->isNotify()) {
            return;
        }

        $payment->loadMissing('magmaPaymentRequest', 'client');

        $client = $payment->client;

        app(MagmaHttpRepositoryInterface::class)->notifyPaymentStatus(
            NotifyPaymentStatusRequestDTO::from([
                'transaction_id'       => $payment->magmaPaymentRequest->transaction_id,
                'status'               => $payment->status,
                'origin'               => $payment->magmaPaymentRequest->origin,
                'webhook_path'         => $client?->settings['webhook_path'] ?? config('services.magma.webhook_path'),
                'webhook_access_token' => $client?->getWebhookAccessToken() ?? (string) config('services.magma.access_key'),
            ])
        );
    }
}
