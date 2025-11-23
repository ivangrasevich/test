<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqBeneficiaryAccountResponse extends Data
{
    public function __construct(
        public string $id,
        public string $currency,
        public ?string $accountHolder,
        public ?string $nickname,
        public ?string $accountNumber,
        public ?string $iban,
        public ?string $sortCode,
        public ?string $swiftBic,
        public ?string $defaultReference,
    ) {}
}
