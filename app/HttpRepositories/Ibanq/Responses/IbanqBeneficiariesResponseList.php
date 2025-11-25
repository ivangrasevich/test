<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqBeneficiariesResponseList extends Data
{
    public function __construct(
        /** @var ?IbanqBeneficiariesResponse[] $data */
        public ?array $data,
    ) {}
}
