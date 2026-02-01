<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class PurposeOfPaymentDTO extends Data
{
    public function __construct(
        public string $purposeCode,
    ) {}
}
