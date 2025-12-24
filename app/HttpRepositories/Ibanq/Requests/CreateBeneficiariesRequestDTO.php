<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;
use App\HttpRepositories\Ibanq\Responses\IbanqAddressDTO;

final class CreateBeneficiariesRequestDTO extends Data
{
    public function __construct(
        public string $type,
        public IbanqAddressDTO $address,

        public ?string $firstNames,
        public ?string $lastName,
        public ?string $name,
        public string $customerReference,
        public string $uniqueReference,
    ) {}
}
