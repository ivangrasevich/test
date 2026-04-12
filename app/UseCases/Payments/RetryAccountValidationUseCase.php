<?php

declare(strict_types=1);

namespace App\UseCases\Payments;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Enums\SyncStatusEnum;
use App\Enums\PaymentStatusEnum;
use App\Exceptions\BusinessException;
use App\Services\PaymentProviderFactory;
use App\Providers\PaymentProviders\FcbProvider;

readonly class RetryAccountValidationUseCase
{
    public function __construct(
        private PaymentProviderFactory $providerFactory,
    ) {
    }

    public function execute(Payment $payment): void
    {
        if ($payment->status !== PaymentStatusEnum::BANK_ERROR->value) {
            throw new BusinessException('Payment must be in BANK_ERROR status to retry validation.');
        }

        if ($payment->provider !== BankEnum::FCB->value) {
            throw new BusinessException('Retry validation is only supported for FCB payments.');
        }

        $account = $payment->beneficiaryAccount;
        if ($account === null) {
            throw new BusinessException('No beneficiary account linked to this payment.');
        }

        $accountNumber = $account->account_number;
        if (empty($accountNumber)) {
            throw new BusinessException('FCB: Account number is required.');
        }

        $payment->loadMissing('client');

        if ($payment->client === null) {
            throw new BusinessException("Payment [{$payment->id}] has no associated client.");
        }

        // Создаём FCB-провайдер с credentials конкретного клиента
        $provider = $this->providerFactory->forClient($payment->client, $payment->provider);

        // forClient гарантирует FcbProvider для 'fcb', но добавляем явную проверку
        if (!$provider instanceof FcbProvider) {
            throw new BusinessException('Internal: expected FcbProvider for FCB payment.');
        }

        // Публичный метод FcbProvider::validateAccount() вызывает приватный validateAccountInFcb()
        $provider->validateAccount($accountNumber);

        $account->status = SyncStatusEnum::SYNCED->value;
        $account->save();

        $payment->beneficiary_account_id = $account->id;
        $payment->status = PaymentStatusEnum::ON_REVIEW->value;
        $payment->save();
    }
}
