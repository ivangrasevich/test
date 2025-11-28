<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class ClientPaymentRequestData extends Data
{
    public function __construct(
        public string $key,
        public string $type,
        public float $amount,
        public string $currency,
        public string $vendor,
        public string $status,
        public string $wallet_id,

        public ?string $payment_execution_type,
        public ?string $beneficiary_id,
        public ?string $beneficiary_account_id,
        public ?string $payment_channel_type,
        public bool $is_own_funds_transfer,
        public bool $is_advance_transaction,

        public ?string $reference,
        public ?string $reference_2,
        // full_reference можно оставить, но он не мапится в колонку
        public ?string $full_reference,

        public ?string $company_name,
        public ?int $customer_id,
        public ?string $business_profile_id,

        public ?string $valued_at,
        public ?string $created_at,
        public ?string $completed_at,

        public ?PaymentPayerData $payer,
        public ?PaymentPayeeData $payee,
    ) {
    }
}
