<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Responses;

use Spatie\LaravelData\Data;

final class IbanqBeneficiariesResponseList extends Data
{
    public function __construct(
        public ?IbanqWalletResponse $data,
        public int $total,
        public int $offset,
        public int $limit,
        public int $count,
    ) {}
}
