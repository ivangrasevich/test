<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

/**
 * FCB API Header DTO according to MAGMAH2H specification.
 *
 * Header fields are required for all FCB API requests.
 * Format follows FCB Integration Specification Document v1.0.
 */
final class FcbHeaderDTO extends Data
{
    public const string SERVICE_REQUEST_ID_ACCOUNT_VALIDATION = 'ACCOUNTVALIDATION';
    public const string SERVICE_REQUEST_ID_PAYMENT = 'HOTPAYMENT';
    public const string SERVICE_REQUEST_ID_TRANSACTION_INQUIRY = 'H2HTRANINQUIRY';
    public const string SERVICE_NAME_INQUIRY = 'INQUIRY';
    public const string SERVICE_NAME_PAYMENT = 'PAYMENT';
    public const string SERVICE_NAME_TRANSACTION_INQUIRY = 'H2HTRANINQUIRY';

    public function __construct(
        public string $requestUUId,
        public string $serviceRequestVersion,
        public string $serviceRequestId,
        public string $apiVersion,
        public string $serviceName,
        public string $channelId,
        public string $messageDateTime,
        public string $countryCode,
    ) {
    }

    /**
     * Create header for Account Validation request.
     *
     * Per FCB spec (page 18):
     * - serviceRequestId: "ACCOUNTVALIDATION"
     * - serviceName: "INQUIRY"
     */
    public static function forAccountValidation(): self
    {
        return new self(
            requestUUId: (string) Str::uuid(),
            serviceRequestVersion: '10.2',
            serviceRequestId: self::SERVICE_REQUEST_ID_ACCOUNT_VALIDATION,
            apiVersion: '10.2',
            serviceName: self::SERVICE_NAME_INQUIRY,
            channelId: 'MAGMAH2H',
            messageDateTime: self::formatDateTime(),
            countryCode: 'BW',
        );
    }

    /**
     * Create header for INT Payment request.
     *
     * Per FCB spec (page 12):
     * - serviceRequestId: "HOTPAYMENT"
     * - serviceName: "PAYMENT"
     */
    public static function forPayment(): self
    {
        return new self(
            requestUUId: (string) Str::uuid(),
            serviceRequestVersion: '10.2',
            serviceRequestId: self::SERVICE_REQUEST_ID_PAYMENT,
            apiVersion: '1.0',
            serviceName: self::SERVICE_NAME_PAYMENT,
            channelId: 'MAGMAH2H',
            messageDateTime: self::formatDateTime(),
            countryCode: 'BW',
        );
    }

    /**
     * Create header for H2H Transaction Inquiry request.
     *
     * Per FCB spec (page 19-20):
     * - serviceRequestId: "H2HTRANINQUIRY"
     * - serviceName: "H2HTRANINQUIRY"
     * - serviceRequestVersion: "1"
     * - apiVersion: "1"
     */
    public static function forTransactionInquiry(): self
    {
        return new self(
            requestUUId: (string) Str::uuid(),
            serviceRequestVersion: '1',
            serviceRequestId: self::SERVICE_REQUEST_ID_TRANSACTION_INQUIRY,
            apiVersion: '1',
            serviceName: self::SERVICE_NAME_TRANSACTION_INQUIRY,
            channelId: 'MAGMAH2H',
            messageDateTime: self::formatDateTime(),
            countryCode: 'BW',
        );
    }

    /**
     * Legacy factory method for backwards compatibility.
     *
     * @deprecated Use forAccountValidation() or forPayment() instead.
     */
    public static function make(string $serviceName): self
    {
        if (strtoupper($serviceName) === 'ACCOUNTVALIDATION' || $serviceName === 'AccountValidation') {
            return self::forAccountValidation();
        }

        return self::forPayment();
    }

    /**
     * Format datetime according to FCB spec: "YYYY-MM-DDTHH:mm:ss.sss".
     *
     * Per FCB spec examples (pages 8, 12, 18):
     * - "2025-09-25T22:02:48.000"
     * - "2025-06-26T10:05:15.000"
     * Format includes milliseconds but no timezone suffix.
     */
    private static function formatDateTime(): string
    {
        return now()->format('Y-m-d\TH:i:s') . '.000';
    }

    public function toArray(): array
    {
        return [
            'requestUUId' => $this->requestUUId,
            'serviceRequestVersion' => $this->serviceRequestVersion,
            'serviceRequestId' => $this->serviceRequestId,
            'apiVersion' => $this->apiVersion,
            'serviceName' => $this->serviceName,
            'channelId' => $this->channelId,
            'messageDateTime' => $this->messageDateTime,
            'countryCode' => $this->countryCode,
        ];
    }
}
