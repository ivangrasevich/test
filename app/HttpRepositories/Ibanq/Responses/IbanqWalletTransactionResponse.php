<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqWalletTransactionResponse extends Data
{
    public function __construct(
        public string $id,
        public string $date,
        public string $type,
        /** @var array{amount: string, currency: string} */
        public array $amount,
        public ?string $otherParty = null,
        public ?string $accountNumber = null,
        public ?string $swiftBic = null,
        public ?string $sortCode = null,
        public ?string $reference = null,
        public ?string $reasonForReturn = null,
    ) {}
}
