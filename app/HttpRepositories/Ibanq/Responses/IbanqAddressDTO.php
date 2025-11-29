<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqAddressDTO extends Data
{
    public function __construct(
        public ?string $addressLine1,
        public ?string $addressLine2,
        public string $city,
        public ?string $postCode,
        public string $country,
    ) {}
}
