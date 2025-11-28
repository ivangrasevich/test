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
        public string $type,
        public ?string $customerReference,
        public ?string $email,
        public ?string $phone,
        public ?string $uniqueReference,
        public IbanqAddressDTO $address,
    ) {}
}
