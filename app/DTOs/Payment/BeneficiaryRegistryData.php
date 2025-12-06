<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class BeneficiaryRegistryData extends Data
{
    public function __construct(
        public string $_id,
        public ?string $type,
        public ?string $country,
        public ?string $canonical_name,
        public ?string $company_name,
        public ?string $registration_number,
        public ?string $inn,
        public ?string $country_of_incorporation,
        public ?string $created_at,
        public ?string $updated_at,
    ) {
    }
}
