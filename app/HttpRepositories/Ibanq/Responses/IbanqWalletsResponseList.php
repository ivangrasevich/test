<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqWalletsResponseList extends Data
{
    public function __construct(
        /** @var IbanqWalletListItemResponse[] */
        public array $data,
        public int $total,
        public int $count,
    ) {}
}
