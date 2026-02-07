<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Spatie\LaravelData\Data;

final class FcbAccountValidationRequestDTO extends Data
{
    public function __construct(
        public FcbHeaderDTO $header,
        public string $accountId,
    ) {
    }

    public function toRequestPayload(): array
    {
        return [
            'header' => $this->header->toArray(),
            'data' => [
                'accountId' => $this->accountId,
            ],
        ];
    }
}
