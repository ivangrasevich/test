<?php

declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Client\PendingRequest;
use App\Http\Middleware\OutgoingHttpApiLogger;
use App\Exceptions\IbanqBeneficiaryDeletedException;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqPaymentResponse;
use App\HttpRepositories\Ibanq\Requests\CreatePaymentRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Requests\CreateThirdPartyPaymentRequestDTO;
use App\HttpRepositories\Ibanq\Requests\CreateBeneficiaryAccountRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiaryAccountListResponse;

class IbanqHttpRepository implements IbanqHttpRepositoryInterface
{
    /* =========================================================
     *                        Wallets
     * ======================================================= */

    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsResponseList
    {
        $response = $this->baseRequest()->get('/api/wallets', [
            'offset' => $offset,
            'limit' => $limit,
        ]);

        $this->handleResponseErrors($response);

        return IbanqWalletsResponseList::from($response->json());
    }

    public function wallet(string $id): IbanqWalletResponse
    {
        $response = $this->baseRequest()->get("/api/wallets/{$id}");

        $this->handleResponseErrors($response);

        return IbanqWalletResponse::from($response->json());
    }

    // дополнительный удобный метод, не в интерфейсе — можно оставить как есть
    public function listWallets(array $query = []): IbanqWalletsResponseList
    {
        $response = $this->baseRequest()->get('/wallets', $query);
        $this->handleResponseErrors($response);

        return IbanqWalletsResponseList::from($response->json());
    }

    public function viewWallet(string $walletId): IbanqWalletResponse
    {
        $response = $this->baseRequest()->get("/wallets/{$walletId}");
        $this->handleResponseErrors($response);

        return IbanqWalletResponse::from($response->json());
    }

    public function viewWalletTransactions(string $walletId, array $query = []): array
    {
        $response = $this->baseRequest()
            ->get("/wallets/{$walletId}/transactions", $query);

        $this->handleResponseErrors($response);

        return $response->json();
    }

    /* =========================================================
     *                    Beneficiaries
     * ======================================================= */

    /**
     * GET /beneficiaries (listBeneficiaries).
     */
    public function listBeneficiaries(string $uniqueReference): IbanqBeneficiariesResponseList
    {
        $response = $this->baseRequest()->get('/beneficiaries?uniqueReference=' . $uniqueReference);
        $this->handleResponseErrors($response);

        return IbanqBeneficiariesResponseList::from($response->json());
    }

    /**
     * POST /v2/beneficiaries (createBeneficiaryV2).
     */
    public function createBeneficiary(CreateBeneficiariesRequestDTO $dto): string
    {
        $payload = array_filter($dto->toArray(), static fn($value) => $value !== null);

        $response = $this->baseRequest()->post('/v2/beneficiaries', $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * GET /beneficiaries/{beneficiaryId} (viewBeneficiary).
     */
    public function viewBeneficiary(string $beneficiaryId): array
    {
        $response = $this->baseRequest()->get("/beneficiaries/{$beneficiaryId}");
        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * PATCH /v2/beneficiaries/{beneficiaryId} (updateBeneficiaryV2).
     */
    public function updateBeneficiary(string $beneficiaryId, array $payload): void
    {
        $payload = array_filter($payload, static fn($value) => $value !== null);

        $response = $this->baseRequest()
            ->patch("/v2/beneficiaries/{$beneficiaryId}", $payload);

        $this->handleResponseErrors($response);
    }

    /**
     * DELETE /beneficiaries/{beneficiaryId} (deleteBeneficiary).
     */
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

    /**
     * GET /beneficiaries/{beneficiaryId}/accounts (listBeneficiaryAccounts).
     */
    public function listBeneficiaryAccounts(string $beneficiaryId): IbanqBeneficiaryAccountListResponse
    {
        $response = $this->baseRequest()->get("/beneficiaries/{$beneficiaryId}/accounts?createdAt=desc");
        $this->handleResponseErrors($response);

        return IbanqBeneficiaryAccountListResponse::from($response->json());
    }

    /**
     * POST /beneficiaries/{beneficiaryId}/accounts (addBeneficiaryAccountV2).
     */
    public function addBeneficiaryAccount(string $beneficiaryId, CreateBeneficiaryAccountRequestDTO $dto): string
    {
        $payload = array_filter($dto->toArray(), static fn($value) => $value !== null);

        $response = $this->baseRequest()->post("/v2/beneficiaries/{$beneficiaryId}/accounts", $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * GET /beneficiaries/{beneficiaryId}/accounts/{beneficiaryAccountId}.
     */
    public function viewBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): array
    {
        $response = $this->baseRequest()
            ->get("/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}");

        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * PATCH /v2/beneficiaries/{beneficiaryId}/accounts/{beneficiaryAccountId}.
     */
    public function updateBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId, array $payload): void
    {
        $payload = array_filter($payload, static fn($value) => $value !== null);

        $response = $this->baseRequest()
            ->patch("/v2/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}", $payload);

        $this->handleResponseErrors($response);
    }

    /**
     * DELETE /beneficiaries/{beneficiaryId}/accounts/{beneficiaryAccountId}.
     */
    public function deleteBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): void
    {
        $response = $this->baseRequest()
            ->delete("/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}");

        $this->handleResponseErrors($response);
    }

    /* =========================================================
     *                        Payments
     * ======================================================= */

    /**
     * POST /v2/payments (createPaymentV2).
     */
    public function createPayment(CreatePaymentRequestDTO $dto): string
    {
        $payload = array_filter($dto->toArray(), static fn($value) => $value !== null);

        $response = $this->baseRequest()->post('/v2/payments', $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * POST /v2/third-party-payments (Create a third party payment).
     */
    public function createThirdPartyPayment(CreateThirdPartyPaymentRequestDTO $dto): string
    {
        $response = $this->baseRequest()->post('/v2/third-party-payments', $dto->toArray());
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * GET /payments (listPayments).
     */
    public function listPayments(array $filters = []): array
    {
        $response = $this->baseRequest()->get('/payments', $filters);
        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * GET /payments/{paymentId} (viewPayment).
     */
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
            throw new BusinessException($prefix . $response->body());
        }

        if ($response->status() === 410 && str_contains($response->body(), 'Beneficiary was already deleted')) {
            throw new IbanqBeneficiaryDeletedException($response->body());
        }

        if ($response->clientError()) {
            throw new BusinessException($prefix . $response->body());
        }
    }

    private function baseRequest(): PendingRequest
    {
        $token = $this->getToken();

        return Http::baseUrl(config('services.ibanq.domain_api'))
            ->withMiddleware(new OutgoingHttpApiLogger)
            ->acceptJson()
            ->asJson()
            ->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->connectTimeout(20)
            ->timeout(20);
    }

    private function getToken(): string
    {
        $cacheKey = 'ibanq-token';

        try {
            return Cache::remember($cacheKey, 3000, function () {
                $cfg = config('services.ibanq');

                $response = Http::asForm()
                    ->acceptJson()
                    ->post($cfg['domain_api'] . '/oauth/token', [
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
            Cache::forget($cacheKey);

            throw $e;
        }
    }
}
