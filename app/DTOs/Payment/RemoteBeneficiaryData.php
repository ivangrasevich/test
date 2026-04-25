<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

/**
 * Data returned by a provider when a beneficiary is found on the bank side.
 *
 * Replaces the untyped ?array previously returned by PaymentProviderInterface::searchBeneficiary().
 * Kept minimal intentionally — only the external ID is universally meaningful across all banks.
 */
final readonly class RemoteBeneficiaryData
{
    public function __construct(
        public string $id,
    ) {}
}
