<?php

declare(strict_types=1);

namespace App\DTOs\Statement;

use Spatie\LaravelData\Data;

final class CreateStatementRequestData extends Data
{
    public function __construct(
        public string $provider,
        public string $account,
        public string $currency,
        public string $transaction_id,
        public string $period_from,
        public string $period_to,
        public bool $auto_send_to_magma,
        public ?string $origin = null,
        public ?string $delivery_email = null,
    ) {}
}
