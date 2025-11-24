<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PreparedPayeeAddress extends Data
{
    public function __construct(
        public ?string $buildingNumber,
        public ?string $buildingName,
        public ?string $streetName,
        public ?string $city,
        public ?string $postCode,
        public ?string $country,
    ) {
    }
}
