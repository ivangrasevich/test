<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PaymentPayeeData extends Data
{
    public function __construct(
        public string $inn,
        public string $iban,
        public string $name,

        public PaymentAddressData $address,

        public ?string $code_vo,
        public ?string $bank_name,
        public ?string $sort_code,
        public ?string $wallet_id,
        public ?string $swift_code,
        public ?string $second_name,
        public ?string $bank_country,
        public string $profile_type,
        public string $account_holder,
        public ?string $account_number,
        public string $beneficiary_id,
        public ?string $account_holder_2,
        public ?string $business_profile_id,
        public ?string $registration_number,
        public ?string $correspondent_bank_name,
        public ?string $correspondent_bank_swift,
        public ?string $country_of_incorporation,
        public ?string $correspondent_bank_account,
    ) {
    }
}
