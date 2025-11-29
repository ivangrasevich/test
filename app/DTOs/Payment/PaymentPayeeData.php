<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PaymentPayeeData extends Data
{
    public function __construct(
        public ?string $name,
        public ?string $lastName,
        public ?string $fistName,
        public string $profile_type,
        public ?string $business_profile_id,
        public string $account_holder,
        public ?string $iban,
        public ?string $account_number,

        public ?string $beneficiary_id,
        public ?string $wallet_id,
        public ?string $bank_name,
        public ?string $sort_code,
        public ?string $swift_code,
        public ?string $bank_country,
        public ?string $correspondent_bank_swift,
        public ?string $correspondent_bank_name,
        public ?string $correspondent_bank_account,

        public ?PaymentAddressData $address,
    ) {
    }
}
