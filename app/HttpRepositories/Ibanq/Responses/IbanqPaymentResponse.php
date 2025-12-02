<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqPaymentResponse extends Data
{
    public function __construct(
        public ?string $batch_id,
        public ?string $reference,
        public string $status,
    ) {
    }
}
