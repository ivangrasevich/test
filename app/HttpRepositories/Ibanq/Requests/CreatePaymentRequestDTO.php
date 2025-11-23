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

        public ?string $batchId = null,
        public ?string $sendOn = null,
        public ?string $arriveBy = null,
        public ?string $paymentMethod = null,
        public ?PurposeOfPaymentDTO $purposeOfPayment = null,
    ) {}
}
