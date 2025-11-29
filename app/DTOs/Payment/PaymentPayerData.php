<?php
declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PaymentPayerData extends Data
{
    public function __construct(
        public ?string $name,
        public ?string $firstName,
        public ?string $lastName,

        // В одном случае приходит profile_type, в другом type
        public ?string $profile_type,
        public ?string $type,

        public ?string $iban,
        public ?string $wallet_id,
        public ?string $business_profile_id,

        public ?string $bank_name,
        public ?string $sort_code,
        public ?string $swift_code,
        public ?string $bank_country,
        public ?string $registration_number,
        public ?string $country_of_incorporation,

        public ?PaymentAddressData $address,
    ) {
    }
}
