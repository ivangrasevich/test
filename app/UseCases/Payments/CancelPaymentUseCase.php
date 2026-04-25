<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Models\Payment;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\Services\PaymentStateMachine;

class CancelPaymentUseCase
{
    public function __construct(
        private readonly PaymentStateMachine $stateMachine,
    ) {}

    /**
     * Cancel a single payment.
     *
     * Silently skips if the payment is not found or is already in a non-cancellable status.
     * This makes bulk-cancel loops safe: an individual payment that was already processed
     * by another request will not raise an error that aborts the rest of the batch.
     */
    public function execute(int $paymentId, int $userId): void
    {
        DB::transaction(function () use ($paymentId, $userId): void {
            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->with('magmaPaymentRequest')
                ->lockForUpdate()
                ->find($paymentId);

            if ($payment === null) {
                return;
            }

            // tryFrom() returns null for unknown DB values — treat them as non-cancellable.
            $currentStatus = PaymentStatusEnum::tryFrom($payment->status);
            if ($currentStatus === null || !$this->stateMachine->canTransition($currentStatus, PaymentStatusEnum::CANCELLED)) {
                return;
            }

            $payment->status = PaymentStatusEnum::CANCELLED->value;
            // approved_by_id / approved_at are reused for the cancelling admin until
            // a dedicated cancelled_by_id column is added.
            $payment->approved_by_id = $userId;
            $payment->approved_at = now();
            $payment->save();

            if ($payment->magmaPaymentRequest !== null) {
                $payment->magmaPaymentRequest->status = PaymentStatusEnum::CANCELLED->value;
                $payment->magmaPaymentRequest->save();
            }
        });
    }
}
