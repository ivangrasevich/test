<?php

declare(strict_types=1);

namespace App\HttpRepositories\Magma;

use App\Http\Middleware\OutgoingHttpApiLogger;
use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;
use App\HttpRepositories\Magma\Requests\NotifyStatementTransactionRequestDTO;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class MagmaHttpRepository implements MagmaHttpRepositoryInterface
{
    public function notifyPaymentStatus(NotifyPaymentStatusRequestDTO $DTO): void
    {
        $this->baseRequest($DTO->origin, $DTO->webhook_access_token)
            ->post($DTO->webhook_path, $DTO->toPayload());
    }

    public function notifyStatementTransaction(NotifyStatementTransactionRequestDTO $DTO): void
    {
        $this->baseRequest($DTO->origin, $DTO->webhook_access_token)
            ->post(NotifyStatementTransactionRequestDTO::WEBHOOK_PATH, $DTO->toPayload())
            ->throw();
    }

    private function baseRequest(string $origin, string $accessToken): PendingRequest
    {
        return Http::baseUrl($origin)
            ->withMiddleware(new OutgoingHttpApiLogger)
            ->withHeaders(['Access-Token' => $accessToken])
            ->connectTimeout(10)
            ->timeout(10);
    }
}
