<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class UpdateBeneficiaryDataDTO extends Data
{
    public function __construct(
        public string $beneficiary_name,
        public string $beneficiary_address_line1,
        public ?string $beneficiary_address_line2,
        public string $beneficiary_city,
        public ?string $beneficiary_postcode,
        public string $beneficiary_country,
    )
    {
    }
}
