<?php

declare(strict_types=1);

namespace App\HttpRepositories\FCB;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use App\Exceptions\BusinessException;
use Illuminate\Http\Client\PendingRequest;
use App\Http\Middleware\OutgoingHttpApiLogger;
use App\HttpRepositories\FCB\Responses\PaymentInquiryResult;
use App\HttpRepositories\FCB\Responses\FcbPaymentResponseDTO;
use App\HttpRepositories\FCB\Requests\FcbIntPaymentRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbAccountValidationRequestDTO;
use App\HttpRepositories\FCB\Requests\FcbTransactionInquiryRequestDTO;
use App\HttpRepositories\FCB\Responses\FcbAccountValidationResponseDTO;

class FcbHttpRepository implements FcbHttpRepositoryInterface
{
    /**
     * @param array $credentials  Расшифрованные credentials из ClientProviderConfig.
     *                            Ожидаемые ключи: 'base_url', 'debit_accounts'.
     */
    public function __construct(
        private readonly array $credentials,
    ) {
    }

    public function validateAccount(FcbAccountValidationRequestDTO $dto): FcbAccountValidationResponseDTO
    {
        $response = $this->baseRequest()->post(
            '/Magicxpi/MgWebRequester.dll?appname=IFSH2H_Inquiry&prgname=HTTP&arguments=-AMainFlow%23Index',
            $dto->toRequestPayload()
        );

        $this->handleResponseErrors($response);

        $json = $response->json() ?? [];

        return FcbAccountValidationResponseDTO::fromResponse($json);
    }

    public function createIntPayment(FcbIntPaymentRequestDTO $dto): FcbPaymentResponseDTO
    {
        $response = $this->baseRequest()->post(
            '/Magicxpi/MgWebRequester.dll?appname=IFSH2H_Payments&prgname=HTTP&arguments=-AMainFlow%23Index',
            $dto->toRequestPayload()
        );

        $this->handleResponseErrors($response);

        $json = $response->json() ?? [];

        return FcbPaymentResponseDTO::fromResponse($json);
    }

    public function inquire(FcbTransactionInquiryRequestDTO $dto): PaymentInquiryResult
    {
        $response = $this->baseRequest()->post(
            '/Magicxpi/MgWebRequester.dll?prgname=HTTP&appname=IFSWebServices&arguments=-AMainFlow%23Index',
            $dto->toArray()
        );

        $this->handleResponseErrors($response);

        return PaymentInquiryResult::fromResponse($response->json());
    }

    private function baseRequest(): PendingRequest
    {
        return Http::baseUrl($this->credentials['base_url'])
            ->withMiddleware(new OutgoingHttpApiLogger())
            ->acceptJson()
            ->asJson()
            ->connectTimeout(30)
            ->timeout(60);
    }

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
