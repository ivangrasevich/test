<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqWalletResponseDTO extends Data
{
    public function __construct(
        public string $id,
        public string $accountName,
        public string $iban,
        public ?string $swiftBic,
        public string $accountNumber,
        public string $sortCode,
        public array $balances,
        public array $meta,
    ) {}
}
