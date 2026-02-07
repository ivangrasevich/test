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

        $new = $payment->status;
        $newStatus = PaymentStatusEnum::tryFrom($new);

        if (!$newStatus || !$newStatus->isNotify()) {
            return;
        }

//        $payment->loadMissing('magmaPaymentRequest');
//        app(MagmaHttpRepositoryInterface::class)->notifyPaymentStatus(NotifyPaymentStatusRequestDTO::from([
//            'transaction_id'     => $payment->magmaPaymentRequest->transaction_id,
//            'status'            => $payment->status,
//            'origin'            => $payment->magmaPaymentRequest->origin,
//        ]));
    }
}
