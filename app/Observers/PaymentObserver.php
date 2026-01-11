<?php

declare(strict_types=1);

namespace App\Observers;

use App\HttpRepositories\Magma\MagmaHttpRepositoryInterface;
use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;
use App\Models\Payment;
use App\Enums\PaymentStatusEnum;

final class PaymentObserver
{
    public function updated(Payment $payment): void
    {
        if (!$payment->wasChanged('status')) {
            return;
        }

        $new = $payment->status;
        $newStatus = PaymentStatusEnum::tryFrom($new);

        if (!$newStatus || !$newStatus->isFinal()) {
            return;
        }

        $payment->loadMissing('magmaPaymentRequest');
        app(MagmaHttpRepositoryInterface::class)->notifyPaymentStatus(NotifyPaymentStatusRequestDTO::from([
            'transactionId'     => $payment->magmaPaymentRequest->transaction_id,
            'status'            => $payment->status,
            'bankStatus'        => $payment->bank_status,
            'externalPaymentId' => $payment->external_payment_id,
        ]));
    }
}
