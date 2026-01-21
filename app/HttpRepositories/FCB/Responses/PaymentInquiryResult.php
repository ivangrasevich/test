<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Responses;

use Spatie\LaravelData\Data;

class PaymentInquiryResult extends Data
{
    public function __construct(
        public bool    $found,
        public bool    $isSuccessful,
        public ?string $externalTransactionId,
        public ?string $rawStatus,
        public array   $rawResponse,
    ) {}
}

