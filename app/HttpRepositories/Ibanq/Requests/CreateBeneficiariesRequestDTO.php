<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;

final class CreateBeneficiariesRequestDTO extends Data
{
    public function __construct(
        public ?string $firstName = null,
        public ?string $lastName = null,
        public ?string $name,
        public string $type,
        public ?string $customerReference,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $uniqueReference = null,
        public IbanqAddressDTO $address,
    ) {}
}
