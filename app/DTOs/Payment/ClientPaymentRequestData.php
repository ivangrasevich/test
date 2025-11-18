<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class ClientPaymentRequestData extends Data
{
    public function __construct(
        public string $key,
        public string $type,
        public int $amount,
        public string $currency,
        public string $vendor,
        public string $status,
        public string $wallet_id,

        public ?string $payment_execution_type,
        public ?string $beneficiary_id,
        public ?string $beneficiary_account_id,
        public ?string $payment_channel_type,
        public bool $is_own_funds_transfer = false,
        public bool $is_advance_transaction = false,
        public ?string $reference = null,

        public ?PaymentPayerData $payer = null,
        public ?PaymentPayeeData $payee = null,
    ) {
    }
}
