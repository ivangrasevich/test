<?php
declare(strict_types=1);

namespace App\HttpRepositories\Ibanq;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use App\Exceptions\IbanqClientException;
use App\Exceptions\IbanqServerException;
use Illuminate\Http\Client\PendingRequest;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletResponseDTO;
use App\HttpRepositories\Ibanq\Responses\IbanqWalletsListResponseDTO;

class IbanqHttpRepository implements IbanqHttpRepositoryInterface
{
    public function wallets(int $offset = 0, int $limit = 50): IbanqWalletsListResponseDTO
    {
        $response = $this->baseRequest()->get('/api/wallets', [
                'offset' => $offset,
                'limit'  => $limit,
            ]);

        $this->handleResponseErrors($response);

        return IbanqWalletsListResponseDTO::from($response->json());
    }

    public function wallet(string $walletId): IbanqWalletResponseDTO
    {
        $response = $this->baseRequest()->get("/api/wallets/{$walletId}");

        $this->handleResponseErrors($response);

        return IbanqWalletResponseDTO::from($response->json());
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

        return Http::baseUrl(config('services.ibanq'))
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
                ->post($cfg['domain_auth' . '/oauth/token'], [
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
