<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class CreateBeneficiaryAccountRequestDTO extends Data
{
    public function __construct(
        public string $currency,            // ISO 4217, 3 буквы
        public string $accountHolder,
        public string $nickname,
        public string $defaultReference,

        public ?string $accountNumber = null,
        public ?string $iban = null,
        public ?string $swiftBic = null,
        public ?string $sortCode = null,
        public ?string $bankGiro = null,
        public ?string $aba = null,
        public ?string $ach = null,
        public ?string $bsb = null,
        public ?string $institutionNumber = null,
        public ?string $bankCode = null,
        public ?string $branchCode = null,
        public ?string $ifsc = null,
        public ?string $routingInstructions = null,
    ) {}
}
