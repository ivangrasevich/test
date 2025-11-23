<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqAddressDTO extends Data
{
    public function __construct(
        public ?string $buildingNumber = null,
        public ?string $buildingName = null,
        public ?string $streetName = null,
        public ?string $city = null,
        public ?string $postCode = null,
        public ?string $country = null,
    ) {}
}
