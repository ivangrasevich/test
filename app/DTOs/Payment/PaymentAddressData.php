<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class PaymentAddressData extends Data
{
    public function __construct(
        public ?string $city,
        public ?string $country,
        public ?string $address_line1,
        public ?string $address_line2,
        public ?string $post_code,
    ) {
    }
}
