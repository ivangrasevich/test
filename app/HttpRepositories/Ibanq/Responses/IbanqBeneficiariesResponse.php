<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqBeneficiariesResponse extends Data
{
    public function __construct(
        public string $id,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $name,
        public string $type,
        public ?string $email,
        public ?string $phone,
        public ?string $uniqueReference,
        public string $status,
        public bool $canApprove,
    ) {}
}
