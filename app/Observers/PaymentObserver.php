<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use App\Jobs\Payments\SendPaymentWebhookJob;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;

final class PaymentObserver implements ShouldHandleEventsAfterCommit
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

        SendPaymentWebhookJob::dispatch($payment->id);
    }
}
