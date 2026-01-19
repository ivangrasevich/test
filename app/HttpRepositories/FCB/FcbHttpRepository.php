<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\PendingRequest;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Responses\FcbPaymentResponseDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;
use App\HttpRepositories\FCB\Responses\FcbAccountValidationResponseDTO;

class FcbHttpRepository implements FcbHttpRepositoryInterface
{
    private const ENDPOINT = '/IFSWebServices';
    private const SERVICE_ACCOUNT_VALIDATION = 'AccountValidation';
    private const SERVICE_INT_PAYMENT = 'IntPayment';

    public function validateAccount(FcbAccountValidationRequestDTO $dto): FcbAccountValidationResponseDTO
    {
        $payload = $dto->toRequestPayload();

        Log::info('FCB validateAccount request', ['payload' => $payload]);

        $response = $this->baseRequest()->post(
            self::ENDPOINT . '?arguments=-AMainFlow#Index',
            $payload
        );

        $json = $response->json() ?? [];

        return FcbAccountValidationResponseDTO::fromResponse($json);
    }

    public function createIntPayment(FcbIntPaymentRequestDTO $dto): FcbPaymentResponseDTO
    {
        $payload = $dto->toRequestPayload();

        Log::info('FCB createIntPayment request', [
            'transactionNo' => $dto->transactionNo,
            'amount' => $dto->transactionAmount,
            'currency' => $dto->transactionCurrency,
        ]);

        $response = $this->baseRequest()->post(
            self::ENDPOINT . '?arguments=-AMainFlow#Index',
            $payload
        );

        $this->handleResponseErrors($response);

        $json = $response->json() ?? [];

        return FcbPaymentResponseDTO::fromResponse($json);
    }

    private function baseRequest(): PendingRequest
    {
        $config = config('services.fcb');

        return Http::baseUrl($config['base_url'])
            ->acceptJson()
            ->asJson()
            ->withBasicAuth($config['username'], $config['password'])
            ->connectTimeout(30)
            ->timeout(60);
    }

    private function handleResponseErrors(Response $response): void
    {
        if ($response->serverError()) {
            Log::error('FCB server error', ['body' => $response->body()]);
            throw new BusinessException('FCB server error: ' . $response->body());
        }

        if ($response->clientError()) {
            Log::error('FCB client error', ['body' => $response->body()]);
            throw new BusinessException('FCB client error: ' . $response->body());
        }
    }
}
