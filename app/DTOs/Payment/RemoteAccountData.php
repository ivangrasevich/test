<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

/**
 * Data returned by a provider when a beneficiary account is found on the bank side.
 *
 * Replaces the untyped ?array previously returned by PaymentProviderInterface::searchBeneficiaryAccount().
 */
final readonly class RemoteAccountData
{
    public function __construct(
        public string $id,
    ) {}
}
