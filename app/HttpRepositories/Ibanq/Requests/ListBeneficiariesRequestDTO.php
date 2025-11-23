<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq\Requests;

use Spatie\LaravelData\Data;

final class ListBeneficiariesRequestDTO extends Data
{
    public function __construct(
        public ?string $uniqueReference = null,
        public ?string $country = null,
        public ?string $type = null,
        public ?string $name = null,
        public ?string $workflowStatus = null,
        public ?bool $canApprove = null,
        public ?int $offset = null,
        public ?int $limit = null,
        public ?string $createdAtSort = null,
    ) {}
}
