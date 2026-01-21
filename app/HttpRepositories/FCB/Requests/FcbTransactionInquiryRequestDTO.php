<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

final class FcbTransactionInquiryRequestDTO extends Data
{
    public function __construct(
        public string $transactionNo,
        public string $account,
    ) {}
}
