<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class PurposeOfPaymentDTO extends Data
{
    public function __construct(
        public ?string $purposeCode = null,
        public ?string $invoiceNumber = null,
        public ?string $invoiceDate = null,   // 'YYYY-MM-DD'
        public ?int $charityNumber = null,
    ) {}
}
