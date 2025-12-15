<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class CreateThirdPartyPaymentRequestDTO extends Data
{
    public function __construct(
        public string $beneficiaryAccountId,
        public float $amount,
        public string $currency,
        public string $reference,

        // Ultimate debtor (required)
        public string $ultimateDebtorName,
        public string $ultimateDebtorStreetName,
        public string $ultimateDebtorCity,
        public string $ultimateDebtorCountry,
        public string $ultimateDebtorPostCode,
        public string $ultimateDebtorIdentificationNumber,

        public ?PurposeOfPaymentDTO $purposeOfPayment = null,
    ) {}

    public function toArray(): array
    {
        return array_filter(parent::toArray(), static fn ($v) => $v !== null && $v !== '');
    }
}
