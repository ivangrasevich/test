<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Responses;

use Spatie\LaravelData\Data;

final class FcbPaymentResponseDTO extends Data
{
    public function __construct(
        public bool $isSuccess,
        public ?string $message,
        public ?string $errorCode,
        public ?string $paymentId,
        public ?string $status,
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
            paymentId: isset($data['id']) ? (string) $data['id'] : null,
            status: $data['status'] ?? null,
        );
    }
}
