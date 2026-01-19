<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Responses;

use Spatie\LaravelData\Data;

final class FcbAccountValidationResponseDTO extends Data
{
    public function __construct(
        public bool $isSuccess,
        public ?string $message,
        public ?string $errorCode,
        public ?string $accountName,
        public ?string $accountCurrencyCode,
        public ?string $branchId,
        public ?string $accountStatus,
    ) {
    }

    public static function fromResponse(array $response): self
    {
        $status = $response['status'] ?? [];
        $data = $response['data'] ?? [];

        return new self(
            isSuccess: (bool) ($status['isSuccess'] ?? false),
            message: $status['message'] ?? null,
            errorCode: $status['errorCode'] ?? null,
            accountName: $data['accountName'] ?? null,
            accountCurrencyCode: $data['accountCurrencyCode'] ?? null,
            branchId: $data['branchId'] ?? null,
            accountStatus: $data['accountStatus'] ?? null,
        );
    }
}
