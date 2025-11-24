<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;

final class CreateBeneficiariesRequestDTO extends Data
{
    public function __construct(
        public ?string $firstName,
        public ?string $lastName,
        public ?string $name,
        public string $country,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $uniqueReference = null,
        public ?string $dateOfBirth = null,
        public ?string $countryOfBirth = null,
        public ?IbanqAddressDTO $address = null,
    ) {}
}
