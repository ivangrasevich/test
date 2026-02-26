<?php
declare(strict_types=1);

namespace App\HttpRepositories\Magma;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\PendingRequest;
use App\Http\Middleware\OutgoingHttpApiLogger;
use App\HttpRepositories\Magma\Requests\NotifyPaymentStatusRequestDTO;

class MagmaHttpRepository implements MagmaHttpRepositoryInterface
{
    public function notifyPaymentStatus(NotifyPaymentStatusRequestDTO $DTO): void
    {
         $this->baseRequest($DTO->origin)->post('api/en-GB/v1/banking/integrations/webhook/ifx', $DTO->jsonSerialize());
    }

    private function baseRequest(string $origin): PendingRequest
    {
        return Http::baseUrl($origin)
            ->withMiddleware(new OutgoingHttpApiLogger())
            ->withHeaders(['Access-Token' => config('services.magma.access_key')])
            ->connectTimeout(10)
            ->timeout(10);
    }
}
