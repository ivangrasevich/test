<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB;

use App\Http\Middleware\OutgoingHttpApiLogger;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\PendingRequest;
use App\HttpRepositories\FCB\Responses\PaymentInquiryResult;
use App\HttpRepositories\FCB\Responses\FcbPaymentResponseDTO;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbTransactionInquiryRequestDTO;
use App\HttpRepositories\FCB\Responses\FcbAccountValidationResponseDTO;

class FcbHttpRepository implements FcbHttpRepositoryInterface
{
    /**
     * Account Validation endpoint.
     */
    private const string ENDPOINT_ACCOUNT_VALIDATION = '/Magicxpi/MgWebRequester.dll?prgname=HTTP&appname=IFSWebServices_D&arguments=-AMainFlow%23Index';

    /**
     * INT Payment endpoint.
     */
    private const string ENDPOINT_INT_PAYMENT = '/Magicxpi/MgWebRequester.dll?prgname=HTTP&appname=IFSWebServices_D&arguments=-AMainFlow%23Index';
    /**
     * Валидация банковского счёта.
     */
    public function validateAccount(FcbAccountValidationRequestDTO $dto): FcbAccountValidationResponseDTO
    {
        $response = $this->baseRequest()->post(self::ENDPOINT_ACCOUNT_VALIDATION, $dto->toRequestPayload());

        $this->handleResponseErrors($response);

        $json = $response->json() ?? [];

        return FcbAccountValidationResponseDTO::fromResponse($json);
    }

    /**
     * Создание международного платежа (INT).
     */
    public function createIntPayment(FcbIntPaymentRequestDTO $dto): FcbPaymentResponseDTO
    {
        $response = $this->baseRequest()->post(self::ENDPOINT_INT_PAYMENT, $dto->toRequestPayload());

        $this->handleResponseErrors($response);

        $json = $response->json() ?? [];

        return FcbPaymentResponseDTO::fromResponse($json);
    }

    public function inquire(
        FcbTransactionInquiryRequestDTO $dto
    ): PaymentInquiryResult {
        $response = Http::baseUrl(config('services.fcb.base_url'))
            ->acceptJson()
            ->asJson()
            ->timeout(60)
            ->post(
                '/MgWebRequester.dll?prgname=HTTP&appname=IFSWebServices&arguments=-AMainFlow#Index',
                $dto->toArray()
            );

        return PaymentInquiryResult::from($response->json());
    }

    /**
     * Базовый HTTP-клиент с авторизацией.
     */
    private function baseRequest(): PendingRequest
    {
        $config = config('services.fcb');

        return Http::baseUrl($config['base_url'])
            ->withMiddleware(new OutgoingHttpApiLogger())
            ->acceptJson()
            ->asJson()
            ->connectTimeout(30)
            ->timeout(60);
    }

    /**
     * Обработка HTTP-ошибок.
     */
    private function handleResponseErrors(Response $response): void
    {
        if ($response->serverError()) {
            throw new BusinessException("FCB server error ({$response->status()})");
        }

        if ($response->clientError()) {
            throw new BusinessException("FCB client error ({$response->status()})");
        }
    }
}
