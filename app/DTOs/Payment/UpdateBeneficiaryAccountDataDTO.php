<?php

declare(strict_types=1);

namespace App\DTOs\Payment;

use Spatie\LaravelData\Data;

final class UpdateBeneficiaryAccountDataDTO extends Data
{
    public function __construct(
        public string $full_reference,
        public ?string $payment_reason,
    ) {
    }
}
