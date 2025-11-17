<?php
declare(strict_types=1);

namespace App\DTOs;

use Spatie\LaravelData\Data;

class ClientPaymentRequestData extends Data
{
    public function __construct(
        public string $key,
        public string $type,
        public string $bank,
        public float $amount,
        public string $currency,
        public string $wallet_id,
        public array $payer,
        public array $payee,
        public ?string $payment_execution_type,
        public ?string $payment_channel_type,
        public bool $is_own_funds_transfer,
        public bool $is_advance_transaction,
        public ?string $reference,
    ) {}
}
