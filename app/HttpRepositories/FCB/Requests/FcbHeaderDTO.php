<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

final class FcbHeaderDTO extends Data
{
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

    public static function make(string $serviceName): self
    {
        return new self(
            requestUUId: (string) Str::uuid(),
            serviceRequestVersion: config('services.fcb.service_version', '1.0'),
            serviceRequestId: (string) Str::uuid(),
            apiVersion: config('services.fcb.api_version', '1.0'),
            serviceName: $serviceName,
            channelId: config('services.fcb.channel_id', ''),
            messageDateTime: now()->toIso8601String(),
            countryCode: config('services.fcb.country_code', 'BW'),
        );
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
