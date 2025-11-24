<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Exceptions\IbanqClientException;
use App\Exceptions\IbanqServerException;
use Illuminate\Http\Client\PendingRequest;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponse;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsResponseList;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesRequestDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqBeneficiariesResponseList;
use App\HttpRepositories\Ibanq\Requests\ListBeneficiariesAccountsRequestDTO;

class IbanqHttpRepository implements IbanqHttpRepositoryInterface
{
    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsResponseList
    {
        $response = $this->baseRequest()->get('/api/wallets', [
                'offset' => $offset,
                'limit'  => $limit,
            ]);

        $this->handleResponseErrors($response);

        return IbanqWalletsResponseList::from($response->json());
    }

    public function wallet(string $walletId): IbanqWalletResponse
    {
        $response = $this->baseRequest()->get("/api/wallets/{$walletId}");

        $this->handleResponseErrors($response);

        return IbanqWalletResponse::from($response->json());
    }

    public function listWallets(array $query = []): IbanqWalletsResponseList
    {
        $response = $this->baseRequest()->get('/wallets', $query);
        $this->handleResponseErrors($response);

        return IbanqWalletsResponseList::from($response->json());
    }

    /**
     * GET /wallets/{walletId}  (viewBalances / view details and balances).
     */
    public function viewWallet(string $walletId): IbanqWalletResponse
    {
        $response = $this->baseRequest()->get("/wallets/{$walletId}");
        $this->handleResponseErrors($response);

        return IbanqWalletResponse::from($response->json());
    }

    /**
     * GET /wallets/{walletId}/transactions  (viewTransactions)
     * См. #operation/viewTransactions.
     */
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
     * GET /beneficiaries  (listBeneficiaries).
     */
    public function listBeneficiaries(ListBeneficiariesRequestDTO $filters): IbanqBeneficiariesResponseList
    {
        $response = $this->baseRequest()->get('/beneficiaries', $filters);
        $this->handleResponseErrors($response);

        return IbanqBeneficiariesResponseList::from($response->json());
    }

    /**
     * POST /v2/beneficiaries  (createBeneficiaryV2)
     * $payload: IndividualBeneficiaryV2 | CorporateBeneficiaryV2.
     */
    public function createBeneficiary(array $payload): string
    {
        $response = $this->baseRequest()->post('/v2/beneficiaries', $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * GET /beneficiaries/{beneficiaryId}  (viewBeneficiary).
     */
    public function viewBeneficiary(string $beneficiaryId): array
    {
        $response = $this->baseRequest()->get("/beneficiaries/{$beneficiaryId}");
        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * PATCH /v2/beneficiaries/{beneficiaryId}  (updateBeneficiaryV2).
     */
    public function updateBeneficiary(string $beneficiaryId, array $payload): void
    {
        $response = $this->baseRequest()
            ->patch("/v2/beneficiaries/{$beneficiaryId}", $payload);

    }

    /**
     * DELETE /beneficiaries/{beneficiaryId}  (deleteBeneficiary).
     */
    public function deleteBeneficiary(string $beneficiaryId): void
    {
        $response = $this->baseRequest()
            ->delete("/beneficiaries/{$beneficiaryId}");

    }

    /* =========================================================
     *               Beneficiary accounts
     * ======================================================= */

    /**
     * GET /beneficiaries/{beneficiaryId}/accounts  (listBeneficiaryAccounts).
     */
    public function listBeneficiaryAccounts(string $beneficiaryId, ListBeneficiariesAccountsRequestDTO $dto): array
    {
        $response = $this->baseRequest()
            ->get("/beneficiaries/{$beneficiaryId}/accounts", $dto);

        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * POST /beneficiaries/{beneficiaryId}/accounts  (addBeneficiaryAccountV2)
     * $payload: AccountV2.
     */
    public function addBeneficiaryAccount(string $beneficiaryId, array $payload): string
    {
        $response = $this->baseRequest()
            ->post("/beneficiaries/{$beneficiaryId}/accounts", $payload);

        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * GET /beneficiaries/{beneficiaryId}/accounts/{beneficiaryAccountId}
     * (viewBeneficiaryAccount).
     */
    public function viewBeneficiaryAccount(string $beneficiaryId, string $beneficiaryAccountId): array
    {
        $response = $this->baseRequest()
            ->get("/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}");

        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * PATCH /v2/beneficiaries/{beneficiaryId}/accounts/{beneficiaryAccountId}
     * (updateBeneficiaryAccountV2).
     */
    public function updateBeneficiaryAccount(
        string $beneficiaryId,
        string $beneficiaryAccountId,
        array $payload
    ): void {
        $this->baseRequest()
            ->patch(
                "/v2/beneficiaries/{$beneficiaryId}/accounts/{$beneficiaryAccountId}",
                $payload
            );
    }

    /**
     * DELETE /beneficiaries/{beneficiaryId}/accounts/{beneficiaryAccountId}
     * (deleteBeneficiaryAccount).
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
     * POST /v2/payments  (createPaymentV2).
     *
     * Обязательные поля по swagger:
     * - beneficiaryAccountId (uuid)
     * - amount (number)
     * - currency (3-буквенный ISO)
     * - reference (1–140, pattern из swagger)
     *
     * Плюс опциональные: sendOn, arriveBy, paymentMethod, purposeOfPayment и т.д.
     */
    public function createPayment(array $payload): string
    {
        $response = $this->baseRequest()->post('/v2/payments', $payload);
        $this->handleResponseErrors($response);

        return (string) $response->json('id');
    }

    /**
     * GET /payments (listPayments)
     * Все query-параметры (beneficiary, bankAccount, status, sendOnFrom и т.д.)
     * просто прокидываются как есть в $filters.
     */
    public function listPayments(array $filters = []): array
    {
        $response = $this->baseRequest()->get('/payments', $filters);
        $this->handleResponseErrors($response);

        return $response->json();
    }

    /**
     * GET /payments/{paymentId}  (viewPayment).
     */
    public function viewPayment(string $paymentId): array
    {
        $response = $this->baseRequest()->get("/payments/{$paymentId}");
        $this->handleResponseErrors($response);

        return $response->json();
    }

    private function handleResponseErrors(Response $response): void
    {
        $prefix = 'Ошибка на стороне ibanq: ';

        if ($response->serverError()) {
            throw new IbanqServerException($prefix . $response->body());
        }
        if ($response->clientError()) {
            throw new IbanqClientException($prefix . $response->body());
        }
    }

    private function baseRequest(): PendingRequest
    {
        $token = $this->getToken();

        return Http::baseUrl(config('services.ibanq.domain_api'))
            ->acceptJson()
            ->asJson()
            ->withHeaders(['Authorization' => 'Bearer ' . $token])
            ->connectTimeout(60)
            ->timeout(60)
            ->retry(2, 200, static function () {
                // ретраим на сетевых/5xx по умолчанию — поведение Http::retry
                return true;
            });
    }

    private function getToken(): string
    {
        return Cache::remember('ibanq-token', 1800, function () {
            $cfg = config('services.ibanq');

            $response = Http::asForm()
                ->acceptJson()
                ->post($cfg['domain_api'] . '/oauth/token', [
                'grant_type'    => 'password',
                'client_id'     => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'username'      => $cfg['username'],
                'password'      => $cfg['password'],
            ]);

            $this->handleResponseErrors($response);

            return $response->json('access_token');
        });
    }
}
