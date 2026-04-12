<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use Throwable;
use RuntimeException;
use App\Models\Payment;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\Services\PaymentProviderFactory;

class ApprovePaymentUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {
    }

    public function execute(int $paymentId, int $approvedByUserId): void
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->with(['beneficiaryAccount.beneficiary', 'magmaPaymentRequest', 'client'])
            ->where('id', $paymentId)
            ->first();

        if ($payment === null) {
            throw new RuntimeException('Payment not found.');
        }

        if (!empty($payment->external_payment_id)) {
            throw new RuntimeException('Payment already exists in bank.');
        }

        $magma = $payment->magmaPaymentRequest;

        try {
            $account = $payment->beneficiaryAccount;
            if ($account === null) {
                throw new RuntimeException('Beneficiary account is not attached to payment.');
            }

            $beneficiary = $account->beneficiary;

            if (
                $beneficiary->status !== SyncStatusEnum::SYNCED->value ||
                empty($beneficiary->beneficiary_id)
            ) {
                throw new RuntimeException('Beneficiary is not synced with bank.');
            }

            if (
                $account->status !== SyncStatusEnum::SYNCED->value ||
                empty($account->account_id)
            ) {
                throw new RuntimeException('Beneficiary account is not synced with bank.');
            }

            if ($payment->amount <= 0) {
                throw new RuntimeException('Payment amount must be positive.');
            }

            if (empty($payment->currency)) {
                throw new RuntimeException('Payment currency is required.');
            }

            $beneficiaryCountry = $account->bank_country;

            if ($beneficiaryCountry
                && in_array($beneficiaryCountry, config('payments.countries_requiring_payment_reason', []), true)
                && empty($payment->payment_reason)
            ) {
                throw new BusinessException('Payment reason is required for payments to ' . $beneficiaryCountry);
            }

            if ($payment->client === null) {
                throw new BusinessException("Payment [{$payment->id}] has no associated client.");
            }

            // Провайдер с credentials конкретного клиента
            $provider = $this->providerFactory->forClient($payment->client, $payment->provider);

            $payment->status = PaymentStatusEnum::APPROVED->value;
            $payment->approved_by_id = $approvedByUserId;
            $payment->approved_at = now();
            $payment->save();

            $externalPaymentId = $provider->createPayment($payment, $magma);

            $payment->external_payment_id = $externalPaymentId;
            $payment->status = PaymentStatusEnum::CREATED_IN_BANK->value;
            $payment->save();

            $magma->status = PaymentStatusEnum::CREATED_IN_BANK->value;
            $magma->save();
        } catch (Throwable $e) {
            $this->logMagmaError($magma, $e);

            $payment->status = PaymentStatusEnum::BANK_ERROR->value;
            $payment->save();

            $magma->status = PaymentStatusEnum::BANK_ERROR->value;
            $magma->save();

            throw $e;
        }
    }

    private function logMagmaError(MagmaPaymentRequest $magma, Throwable $e): void
    {
        $errors = $magma->errors ?? [];

        $errors[] = [
            'stage' => 'approve_payment',
            'error' => $e->getMessage(),
        ];

        $magma->errors = $errors;
        $magma->save();
    }
}
