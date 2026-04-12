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

        $settings = $payment->client !== null ? ($payment->client->settings ?? []) : [];

        app(MagmaHttpRepositoryInterface::class)->notifyPaymentStatus(
            NotifyPaymentStatusRequestDTO::from([
                'transaction_id'       => $payment->magmaPaymentRequest->transaction_id,
                'status'               => $payment->status,
                'origin'               => $payment->magmaPaymentRequest->origin,
                // Fallback на старый хардкод если настройки не заданы
                'webhook_path'         => $settings['webhook_path'] ?? 'api/en-GB/v1/banking/integrations/webhook/ifx',
                'webhook_access_token' => $settings['webhook_access_token'] ?? config('services.magma.access_key'),
            ])
        );
    }
}
