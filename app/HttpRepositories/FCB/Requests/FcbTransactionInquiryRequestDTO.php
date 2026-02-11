<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Spatie\LaravelData\Data;

final class FcbTransactionInquiryRequestDTO extends Data
{
    public function __construct(
        public FcbHeaderDTO $header,
        public string $transactionNo,
        public string $account,
    ) {}

    public function toArray(): array
    {
        return [
            'header' => $this->header->toArray(),
            'data' => [
                'transactionNo' => $this->transactionNo,
                'account' => $this->account,
            ],
        ];
    }
}
