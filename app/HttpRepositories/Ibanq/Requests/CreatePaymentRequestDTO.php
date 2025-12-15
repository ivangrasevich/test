<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class CreatePaymentRequestDTO extends Data
{
    public function __construct(
        public string $beneficiaryAccountId,
        public float $amount,
        public string $currency,
        public string $reference,
        public ?PurposeOfPaymentDTO $purposeOfPayment = null,
    ) {}
}
