<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use RuntimeException;
use App\Models\Payment;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use Illuminate\Support\Facades\DB;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Services\PaymentStateMachine;
use App\Enums\BankEnum;
use App\Services\PaymentProviderFactory;
use App\Contracts\PaymentProviderInterface;

readonly class ApprovePaymentUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
        private PaymentStateMachine $stateMachine,
    ) {}

    public function execute(int $paymentId, int $approvedByUserId): void
    {
        /** @var array{Payment, PaymentProviderInterface} $phase1 */
        $phase1 = DB::transaction(function () use ($paymentId, $approvedByUserId): array {
            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->with(['beneficiaryAccount.beneficiary', 'magmaPaymentRequest', 'client'])
                ->lockForUpdate()
                ->find($paymentId);

            if ($payment === null) {
                throw new RuntimeException('Payment not found.');
            }

            if (!empty($payment->external_payment_id)) {
                throw new RuntimeException('Payment already exists in bank.');
            }

            $this->validateForApproval($payment);

            $provider = $this->providerFactory->forClient(
                $payment->client ?? throw new BusinessException("Payment [{$payment->id}] has no associated client."),
                $payment->provider
            );

            $currentStatus = PaymentStatusEnum::tryFrom($payment->status)
                ?? throw new RuntimeException("Payment [{$payment->id}] has unknown status: '{$payment->status}'.");
            $this->stateMachine->assertTransition($currentStatus, PaymentStatusEnum::APPROVED);

            $payment->status = PaymentStatusEnum::APPROVED->value;
            $payment->approved_by_id = $approvedByUserId;
            $payment->approved_at = now();
            $payment->save();

            return [$payment, $provider];
        });

        [$payment, $provider] = $phase1;

        $magma = $payment->magmaPaymentRequest
            ?? throw new RuntimeException("Payment [{$payment->id}] has no associated magma payment request.");

        $bank = BankEnum::tryFrom($payment->provider);
        if ($bank !== null && $bank->isAgent()) {
            return;
        }

        // Phase 2 — Submit to bank (outside DB transaction — bank calls must not hold locks).
        $bankCallSucceeded = false;

        try {
            $externalPaymentId = $provider->createPayment($payment, $magma);
            $bankCallSucceeded = true;

            // Phase 3 — Atomically persist result.
            DB::transaction(function () use ($payment, $magma, $externalPaymentId): void {
                $payment->external_payment_id = $externalPaymentId;
                $payment->status = PaymentStatusEnum::CREATED_IN_BANK->value;
                $payment->save();

                $magma->status = PaymentStatusEnum::CREATED_IN_BANK->value;
                $magma->save();
            });

        } catch (Throwable $e) {
            $this->logMagmaError($magma, $e);

            if (!$bankCallSucceeded) {
                DB::transaction(function () use ($payment, $magma): void {
                    $payment->status = PaymentStatusEnum::BANK_ERROR->value;
                    $payment->save();

                    $magma->status = PaymentStatusEnum::BANK_ERROR->value;
                    $magma->save();
                });
            }

            throw $e;
        }
    }

    private function validateForApproval(Payment $payment): void
    {
        $account = $payment->beneficiaryAccount;
        if ($account === null) {
            throw new RuntimeException('Beneficiary account is not attached to payment.');
        }

        $beneficiary = $account->beneficiary;
        if ($beneficiary === null) {
            throw new RuntimeException('Beneficiary no longer exists.');
        }

        if ($beneficiary->status !== SyncStatusEnum::SYNCED->value || empty($beneficiary->beneficiary_id)) {
            throw new RuntimeException('Beneficiary is not synced with bank.');
        }

        if ($account->status !== SyncStatusEnum::SYNCED->value || empty($account->account_id)) {
            throw new RuntimeException('Beneficiary account is not synced with bank.');
        }

        if ($payment->amount <= 0) {
            throw new RuntimeException('Payment amount must be positive.');
        }

        if (empty($payment->currency)) {
            throw new RuntimeException('Payment currency is required.');
        }

        $beneficiaryCountry = $account->bank_country;
        if (
            $beneficiaryCountry
            && in_array($beneficiaryCountry, config('payments.countries_requiring_payment_reason', []), true)
            && empty($payment->payment_reason)
        ) {
            throw new BusinessException('Payment reason is required for payments to ' . $beneficiaryCountry);
        }
    }

    private function logMagmaError(?MagmaPaymentRequest $magma, Throwable $e): void
    {
        if ($magma === null) {
            return;
        }

        try {
            $errors = $magma->errors ?? [];
            $errors[] = ['stage' => 'approve_payment', 'error' => $e->getMessage()];
            $magma->errors = $errors;
            $magma->save();
        } catch (Throwable) {
            // Must not mask the original exception.
        }
    }
}
