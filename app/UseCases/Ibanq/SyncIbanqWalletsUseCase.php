<?php

declare(strict_types=1);

namespace App\UseCases\Ibanq;

use App\Enums\StatementSourceEnum;
use App\Exceptions\BusinessException;
use App\HttpRepositories\Ibanq\IbanqHttpRepository;
use App\Models\Client;
use App\Models\ClientProviderConfig;
use App\Models\ProviderAccount;
use Illuminate\Database\Eloquent\ModelNotFoundException;

readonly class SyncIbanqWalletsUseCase
{
    /**
     * Fetches all wallets from IBANQ for the given client and upserts them
     * into provider_accounts (one record per wallet × currency).
     *
     * @throws BusinessException
     */
    public function execute(Client $client): int
    {
        try {
            $config = ClientProviderConfig::query()
                ->where('client_id', $client->id)
                ->where('provider', 'ibanq')
                ->where('is_active', true)
                ->firstOrFail();
        } catch (ModelNotFoundException) {
            throw new BusinessException("No active IBANQ config for client [$client->slug]");
        }

        $credentials = $config->getDecryptedCredentials();
        $repo = new IbanqHttpRepository(
            credentials: $credentials,
            tokenCacheKey: "ibanq-token-$client->slug",
        );

        $synced = 0;
        $offset = 0;
        $limit = 50;

        do {
            $page = $repo->wallets($offset, $limit);

            foreach ($page->data as $item) {
                $wallet = $repo->wallet($item->id);

                foreach ($wallet->balances as $balance) {
                    $currency = $balance['currency'] ?? null;

                    if (empty($currency)) {
                        continue;
                    }

                    ProviderAccount::query()->updateOrCreate(
                        [
                            'client_id' => $client->id,
                            'provider' => 'ibanq',
                            'external_id' => $wallet->id,
                            'currency' => $currency,
                        ],
                        [
                            'source' => StatementSourceEnum::SELF,
                            'account_number' => $item->accountNumber,
                            'iban' => $item->iban,
                            'label' => $item->accountName,
                            'is_active' => true,
                        ],
                    );

                    $synced++;
                }
            }

            $offset += $limit;
        } while (count($page->data) === $limit && $offset < $page->total);

        return $synced;
    }
}
