<?php

declare(strict_types=1);

namespace App\HttpRepositories\Magma\Requests;

use Spatie\LaravelData\Data;

final class NotifyPaymentStatusRequestDTO extends Data
{
    public function __construct(
        public string $transactionId,
        public string $status,
        public ?string $bankStatus = null,
        public ?string $externalPaymentId = null,
    ) {}
}
