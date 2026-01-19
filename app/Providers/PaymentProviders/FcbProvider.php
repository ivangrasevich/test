<?php

declare(strict_types=1);

namespace App\Providers\PaymentProviders;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\PreparedPaymentContext;

/**
 * Провайдер для интеграции с FCB (First Capital Bank).
 *
 * FCB использует специфический формат запросов с блоками header и data.
 * Этот класс должен быть дополнен реальной логикой после получения
 * полной спецификации FCB API.
 */
final class FcbProvider implements PaymentProviderInterface
{
    public function getProvider(): BankEnum
    {
        return BankEnum::FCB;
    }

    public function searchBeneficiary(PreparedPaymentContext $ctx): ?array
    {
        // TODO: Implement FCB beneficiary search logic
        // FCB может не поддерживать поиск бенефициаров или иметь другую схему
        throw new \RuntimeException('FCB provider: searchBeneficiary not implemented yet');
    }

    public function createBeneficiary(PreparedPaymentContext $ctx): string
    {
        // TODO: Implement FCB beneficiary creation
        // FCB запросы имеют формат:
        // {
        //   "header": { "channelId": "...", "serviceName": "...", ... },
        //   "data": { ... }
        // }
        throw new \RuntimeException('FCB provider: createBeneficiary not implemented yet');
    }

    public function searchBeneficiaryAccount(
        Beneficiary $beneficiary,
        PreparedPaymentContext $ctx
    ): ?array {
        // TODO: Implement FCB beneficiary account search
        throw new \RuntimeException('FCB provider: searchBeneficiaryAccount not implemented yet');
    }

    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx
    ): string {
        // TODO: Implement FCB beneficiary account creation
        throw new \RuntimeException('FCB provider: createBeneficiaryAccount not implemented yet');
    }

    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        // TODO: Implement FCB payment creation
        // FCB может требовать несколько последовательных вызовов для создания платежа
        throw new \RuntimeException('FCB provider: createPayment not implemented yet');
    }

    public function getPaymentStatus(string $externalPaymentId): string
    {
        // TODO: Implement FCB payment status retrieval
        throw new \RuntimeException('FCB provider: getPaymentStatus not implemented yet');
    }

    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string
    {
        // TODO: Implement FCB status mapping when API specs are available
        $bankStatus = strtolower($bankStatus);

        return match ($bankStatus) {
            'completed', 'success' => PaymentStatusEnum::COMPLETED->value,
            'failed', 'rejected', 'error' => PaymentStatusEnum::FAILED->value,
            'cancelled' => PaymentStatusEnum::CANCELLED->value,
            default => $currentLocalStatus,
        };
    }

    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void
    {
        // TODO: Implement FCB beneficiary update
        throw new \RuntimeException('FCB provider: updateBeneficiary not implemented yet');
    }

    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload
    ): void {
        // TODO: Implement FCB beneficiary account update
        throw new \RuntimeException('FCB provider: updateBeneficiaryAccount not implemented yet');
    }
}
