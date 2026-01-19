<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB\Requests;

use Illuminate\Support\Str;
use Spatie\LaravelData\Data;

final class FcbHeaderDTO extends Data
{
    public function __construct(
        public string $channelId,
        public string $serviceName,
        public string $apiVersion,
        public string $requestId,
        public string $timestamp,
    ) {
    }

    public static function make(string $serviceName): self
    {
        return new self(
            channelId: config('services.fcb.channel_id', ''),
            serviceName: $serviceName,
            apiVersion: config('services.fcb.api_version', '1.0'),
            requestId: (string) Str::uuid(),
            timestamp: now()->toIso8601String(),
        );
    }
}
