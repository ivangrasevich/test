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
        public ?PurposeOfPaymentDTO $purposeOfPayment,
        public string $ultimateDebtorName,
        public string $ultimateDebtorStreetName,
        public string $ultimateDebtorCity,
        public string $ultimateDebtorCountry,
        public string $ultimateDebtorPostCode,
        public string $ultimateDebtorIdentificationNumber,
    ) {}
}
