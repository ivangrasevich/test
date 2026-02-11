<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Responses;

use Spatie\LaravelData\Data;

final class PaymentInquiryResult extends Data
{
    public function __construct(
        public bool $found,
        public bool $isSuccessful,
        public ?string $externalTransactionId,
        public ?string $rawStatus,
        public array $rawResponse,
    ) {}

    /**
     * Parse FCB H2HTRANINQUIRY response.
     *
     * Per FCB spec (page 19-20):
     * - Success: status.isSuccess = true, statusCode = "000"
     * - Failure: status.isSuccess = false, statusCode = "001"
     */
    public static function fromResponse(array $response): self
    {
        $status = $response['status'] ?? [];
        $data = $response['data'] ?? [];

        $isSuccess = $status['isSuccess'] ?? false;
        $statusCode = $status['statusCode'] ?? $status['errorCode'] ?? null;
        $finacleTranId = $data['FinacleTranId'] ?? null;

        $found = $isSuccess && !empty($finacleTranId);

        return new self(
            found: $found,
            isSuccessful: $isSuccess,
            externalTransactionId: $finacleTranId ?: null,
            rawStatus: $statusCode,
            rawResponse: $response,
        );
    }
}

