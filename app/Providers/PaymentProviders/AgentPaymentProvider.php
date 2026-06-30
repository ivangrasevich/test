<?php

declare(strict_types=1);

namespace App\Providers\PaymentProviders;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use Illuminate\Support\Str;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\Exceptions\BusinessException;
use App\DTOs\Payment\RemoteAccountData;
use App\Contracts\PaymentProviderInterface;
use App\DTOs\Payment\RemoteBeneficiaryData;
use App\DTOs\Payment\PreparedPaymentContext;

/**
 * Agent-processed bank provider (Sinara, Moskom, etc.).
 * No direct bank API — payments are executed by an external agent via provider-agent API.
 */
final readonly class AgentPaymentProvider implements PaymentProviderInterface
{
    public function __construct(
        private BankEnum $bank,
    ) {}

    public function getProvider(): BankEnum
    {
        return $this->bank;
    }

    public function getFailureStatus(): PaymentStatusEnum
    {
        return PaymentStatusEnum::BANK_ERROR;
    }

    public function searchBeneficiary(PreparedPaymentContext $ctx): ?RemoteBeneficiaryData
    {
        return null;
    }

    public function createBeneficiary(PreparedPaymentContext $ctx): string
    {
        return $this->bank->value . '_local_' . Str::uuid()->toString();
    }

    public function searchBeneficiaryAccount(
        ?string $externalBeneficiaryId,
        PreparedPaymentContext $ctx,
    ): ?RemoteAccountData {
        return null;
    }

    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): string {
        if (empty($ctx->accountNumber) && empty($ctx->iban)) {
            throw new BusinessException($this->bank->value . ': Account number or IBAN is required');
        }

        return $this->bank->value . '_local_acc_' . Str::uuid()->toString();
    }

    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string
    {
        throw new BusinessException(
            $this->bank->value . ' payments are processed by an external agent, not via direct bank API.'
        );
    }

    public function getPaymentStatus(string $externalPaymentId): string
    {
        return PaymentStatusEnum::CREATED_IN_BANK->value;
    }

    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string
    {
        return $currentLocalStatus;
    }

    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void
    {
    }

    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload,
    ): void {
    }
}
