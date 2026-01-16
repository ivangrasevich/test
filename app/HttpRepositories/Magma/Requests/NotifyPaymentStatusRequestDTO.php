<?php

declare(strict_types=1);

namespace App\HttpRepositories\Magma\Requests;

use Spatie\LaravelData\Data;

final class NotifyPaymentStatusRequestDTO extends Data
{
    public function __construct(
        public string $transaction_id,
        public string $status,
        public string $origin,
    ) {}
}
