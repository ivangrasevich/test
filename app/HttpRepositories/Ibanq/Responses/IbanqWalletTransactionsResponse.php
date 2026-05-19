<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqWalletTransactionsResponse extends Data
{
    public function __construct(
        /** @var IbanqWalletTransactionResponse[] */
        public array $items,
        public int $total,
    ) {}
}
