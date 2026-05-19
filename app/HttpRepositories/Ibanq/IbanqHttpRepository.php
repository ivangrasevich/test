<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use App\Exceptions\BusinessException;
use App\Exceptions\IbanqBeneficiaryDeletedException;
use App\Http\Middleware\OutgoingHttpApiLogger;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateThirdPartyPaymentRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountListResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqPaymentResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletListItemResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletTransactionResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletTransactionsResponse;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class IbanqHttpRepository implements IbanqHttpRepositoryInterface
{
    /**
     * @param  array  $credentials  Расшифрованные credentials из ClientProviderConfig.
     * @param  string  $tokenCacheKey  Уникальный ключ кэша токена для данного клиента,
     *                                 например: 'ibanq-token-botswana'.
     *                                 Изолирует OAuth-токены разных клиентов.
     */
    public function __construct(
        private readonly array $credentials,
        private readonly string $tokenCacheKey,
    ) {}

    /* =========================================================
     *                        Wallets
     * ======================================================= */

    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsResponseList
    {
        $response = $this->baseRequest()->get('/wallets', [
            'offset' => $offset,
            'limit' => $limit,
        ]);

        $this->handleResponseErrors($response);

        $json = $response->json();

        return new IbanqWalletsResponseList(
            data: array_map(
                fn (array $item) => IbanqWalletListItemResponse::from($item),
                $json['data'] ?? [],
            ),
            total: $json['meta']['total'] ?? count($json['data'] ?? []),
            count: $json['meta']['count'] ?? count($json['data'] ?? []),
        );
    }

    public function wallet(string $walletId): IbanqWalletResponse
    {
        $response = $this->baseRequest()->get("/wallets/$walletId");

        $this->handleResponseErrors($response);

        return IbanqWalletResponse::from($response->json());
    }

    public function walletTransactionsV2(string $walletId, string $currency, array $query = []): IbanqWalletTransactionsResponse
    {
        $response = $this->baseRequest()
            ->get("/v2/wallets/{$walletId}/transactions/{$currency}", $query);

        $this->handleResponseErrors($response);

        $json = $response->json();

        return new IbanqWalletTransactionsResponse(
            items: array_map(
                fn (array $item) => IbanqWalletTransactionResponse::from($item),
                $json['data'] ?? [],
            ),
            total: $json['meta']['total'] ?? count($json['data'] ?? []),
        );
    }

    /* =========================================================
     *                    Beneficiaries
     * ======================================================= */

    public function listBeneficiaries(string $uniqueReference): IbanqBeneficiariesResponseList
    {
        $response = $this->baseRequest()->get('/beneficiaries?uniqueReference='.$uniqueReference);
        $this->handleResponseErrors($response);

        return IbanqBeneficiariesResponseList::from($response->json());
    }

    public function createBeneficiary(CreateBeneficiariesRequestDTO $dto): string
    {
        $payload = array_filter($dto->toArray(), static fn ($value) => $value !== null);

        $response = $this->baseRequest()->post('/v2/beneficiaries', $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    public function viewBeneficiary(string $beneficiaryId): array
    {
        $response = $this->baseRequest()->get("/beneficiaries/{$beneficiaryId}");
        $this->handleResponseErrors($response);

        return $response->json();
    }

    public function updateBeneficiary(string $beneficiaryId, array $payload): void
    {
        $payload = array_filter($payload, static fn ($value) => $value !== null);

        $response = $this->baseRequest()
            ->patch("/v2/beneficiaries/{$beneficiaryId}", $payload);

        $this->handleResponseErrors($response);
    }

    public function deleteBeneficiary(string $beneficiaryId): void
    {
        $response = $this->baseRequest()
            ->delete("/beneficiaries/{$beneficiaryId}");

        $this->handleResponseErrors($response);
    }

    /* =========================================================
     *               Beneficiary to approve
     * ======================================================= */

    public function approveBeneficiary(string $beneficiaryId): void
    {
        $this->baseRequest()->patch("/v2/beneficiaries/{$beneficiaryId}/approve");
    }

    /* =========================================================
     *               Beneficiary accounts
     * ======================================================= */

    public function listBeneficiaryAccounts(string $beneficiaryId): IbanqBeneficiaryAccountListResponse
    {
        $response = $this->baseRequest()->get("/beneficiaries/{$beneficiaryId}/accounts?createdAt=desc");
        $this->handleResponseErrors($response);

        return IbanqBeneficiaryAccountListResponse::from($response->json());
    }

    public function addBeneficiaryAccount(string $beneficiaryId, CreateBeneficiaryAccountRequestDTO $dto): string
    {
        $payload = array_filter($dto->toArray(), static fn ($value) => $value !== null);

        $response = $this->baseRequest()->post("/v2/beneficiaries/{$beneficiaryId}/accounts", $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    public function viewBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): array
    {
        $response = $this->baseRequest()
            ->get("/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}");

        $this->handleResponseErrors($response);

        return $response->json();
    }

    public function updateBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId, array $payload): void
    {
        $payload = array_filter($payload, static fn ($value) => $value !== null);

        $response = $this->baseRequest()
            ->patch("/v2/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}", $payload);

        $this->handleResponseErrors($response);
    }

    public function deleteBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): void
    {
        $response = $this->baseRequest()
            ->delete("/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}");

        $this->handleResponseErrors($response);
    }

    /* =========================================================
     *                        Payments
     * ======================================================= */

    public function createPayment(CreatePaymentRequestDTO $dto): string
    {
        $payload = array_filter($dto->toArray(), static fn ($value) => $value !== null);

        $response = $this->baseRequest()->post('/v2/payments', $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    public function createThirdPartyPayment(CreateThirdPartyPaymentRequestDTO $dto): string
    {
        $response = $this->baseRequest()->post('/v2/third-party-payments', $dto->toArray());
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    public function listPayments(array $filters = []): array
    {
        $response = $this->baseRequest()->get('/payments', $filters);
        $this->handleResponseErrors($response);

        return $response->json();
    }

    public function viewPayment(string $id): IbanqPaymentResponse
    {
        $response = $this->baseRequest()->get("/payments/{$id}");
        $this->handleResponseErrors($response);

        return IbanqPaymentResponse::from($response->json());
    }

    /* =========================================================
     *                   Тех. методы
     * ======================================================= */

    private function handleResponseErrors(Response $response): void
    {
        $prefix = 'Errors from ibanq: ';

        if ($response->serverError()) {
            throw new BusinessException($prefix.$response->body());
        }

        if ($response->status() === 410 && str_contains($response->body(), 'Beneficiary was already deleted')) {
            throw new IbanqBeneficiaryDeletedException($response->body());
        }

        if ($response->clientError()) {
            throw new BusinessException($prefix.$response->body());
        }
    }

    private function baseRequest(): PendingRequest
    {
        $token = $this->getToken();

        return Http::baseUrl($this->credentials['domain_api'])
            ->withMiddleware(new OutgoingHttpApiLogger)
            ->acceptJson()
            ->asJson()
            ->withHeaders(['Authorization' => 'Bearer '.$token])
            ->connectTimeout(20)
            ->timeout(20);
    }

    private function getToken(): string
    {
        // Каждый клиент имеет свой изолированный кэш токена.
        // Это исключает возможность использования токена одного клиента другим.
        try {
            return Cache::remember($this->tokenCacheKey, 3000, function () {
                $cfg = $this->credentials;

                $response = Http::asForm()
                    ->acceptJson()
                    ->post($cfg['domain_api'].'/oauth/token', [
                        'grant_type' => 'password',
                        'client_id' => $cfg['client_id'],
                        'client_secret' => $cfg['client_secret'],
                        'username' => $cfg['username'],
                        'password' => $cfg['password'],
                    ]);

                $this->handleResponseErrors($response);

                $token = $response->json('access_token');

                if (empty($token)) {
                    throw new \RuntimeException('IBANQ access_token is empty');
                }

                return $token;
            });
        } catch (\Throwable $e) {
            Cache::forget($this->tokenCacheKey);

            throw $e;
        }
    }
}
