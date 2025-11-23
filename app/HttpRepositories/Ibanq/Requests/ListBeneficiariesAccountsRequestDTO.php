<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class ListBeneficiariesAccountsRequestDTO extends Data
{
    public function __construct(
        public ?int $offset = null,
        public ?int $limit = null,
        public ?string $sortCurrency = null,      // 'asc'|'desc'
        public ?string $sortAccountHolder = null, // 'asc'|'desc'
        public ?string $sortNickname = null,
        public ?string $sortAccountNumber = null,
        public ?string $sortIban = null,
        public ?string $sortCreatedAt = null,
    ) {}
}
