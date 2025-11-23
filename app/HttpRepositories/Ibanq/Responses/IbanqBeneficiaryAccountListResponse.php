<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqBeneficiaryAccountListResponse extends Data
{
    public function __construct(
        public ?IbanqBeneficiaryAccountResponse $data,
        public int $total,
        public int $offset,
        public int $limit,
        public int $count,
    ) {}
}
