<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class ClientPaymentRequestData extends Data
{
    public function __construct(
        public string $transaction_id,
        public string $unique_reference,
        public float $amount,
        public string $currency,
        public string $provider,

        public string $full_reference,
        public string $origin,
        public ?string $payment_purpose_code,
        public ?string $payment_purpose_description,
        public ?string $created_at,

        public ?string $beneficiary_account_id,
        public ?string $beneficiary_id,

        public PaymentPayerData $payer,
        public PaymentPayeeData $payee,
        public BeneficiaryRegistryData $beneficiary_registry_data,
    ) {
    }
}
