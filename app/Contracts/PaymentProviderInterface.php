<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Enums\BankEnum;
use App\Models\Payment;
use App\Models\Beneficiary;
use App\Enums\PaymentStatusEnum;
use App\Models\BeneficiaryAccount;
use App\Models\MagmaPaymentRequest;
use App\DTOs\Payment\RemoteAccountData;
use App\DTOs\Payment\RemoteBeneficiaryData;
use App\DTOs\Payment\PreparedPaymentContext;
use App\Exceptions\BeneficiaryNoLongerExistsException;

/**
 * Port interface for bank payment providers.
 *
 * Rules for implementors:
 * - Never throw provider-specific exceptions outward. Wrap them into domain exceptions
 *   (BusinessException, BeneficiaryNoLongerExistsException).
 * - Never touch DB — all persistence is handled by the UseCase layer.
 * - Return null from search methods when the entity is not found; throw only on hard errors.
 */
interface PaymentProviderInterface
{
    /**
     * Returns the bank identifier for this provider.
     */
    public function getProvider(): BankEnum;

    /**
     * The payment status to use when the prepare phase fails.
     *
     * Most providers: FAILED (transient, retriable).
     * Providers without a real beneficiary API (e.g. FCB): BANK_ERROR (needs admin review).
     */
    public function getFailureStatus(): PaymentStatusEnum;

    /**
     * Search for a beneficiary on the bank side.
     *
     * Returns null if not found.
     * Throws BusinessException on hard API errors.
     */
    public function searchBeneficiary(PreparedPaymentContext $ctx): ?RemoteBeneficiaryData;

    /**
     * Create a beneficiary on the bank side.
     *
     * Returns the external beneficiary ID assigned by the bank.
     */
    public function createBeneficiary(PreparedPaymentContext $ctx): string;

    /**
     * Search for a beneficiary account on the bank side.
     *
     * @param  string|null  $externalBeneficiaryId  The bank-side beneficiary ID. Null → return null immediately.
     *
     * Returns null if not found.
     * Throws BeneficiaryNoLongerExistsException if the parent beneficiary was deleted in the bank.
     * Throws BusinessException on other hard API errors.
     */
    public function searchBeneficiaryAccount(
        ?string $externalBeneficiaryId,
        PreparedPaymentContext $ctx,
    ): ?RemoteAccountData;

    /**
     * Create a beneficiary account on the bank side.
     *
     * Returns the external account ID assigned by the bank.
     */
    public function createBeneficiaryAccount(
        Beneficiary $beneficiary,
        BeneficiaryAccount $account,
        PreparedPaymentContext $ctx,
    ): string;

    /**
     * Submit a payment to the bank.
     *
     * Returns the external payment ID assigned by the bank.
     */
    public function createPayment(Payment $payment, MagmaPaymentRequest $magma): string;

    /**
     * Fetch the current status of a payment from the bank.
     *
     * Returns the raw bank status string.
     */
    public function getPaymentStatus(string $externalPaymentId): string;

    /**
     * Map a raw bank status to a local PaymentStatusEnum value.
     *
     * Must always return a valid status — use $currentLocalStatus as the default
     * when the bank status is unknown or intermediate.
     */
    public function mapBankStatusToLocal(string $bankStatus, string $currentLocalStatus): string;

    /**
     * Update beneficiary data on the bank side.
     */
    public function updateBeneficiary(string $externalBeneficiaryId, array $payload): void;

    /**
     * Update a beneficiary account on the bank side.
     */
    public function updateBeneficiaryAccount(
        string $externalBeneficiaryId,
        string $externalAccountId,
        array $payload,
    ): void;
}
