<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Client;
use App\Enums\BankEnum;
use App\Models\ClientProviderConfig;
use App\Exceptions\BusinessException;
use App\Contracts\PaymentProviderInterface;
use App\HttpRepositories\FCB\FcbHttpRepository;
use App\Providers\PaymentProviders\AgentPaymentProvider;
use App\Providers\PaymentProviders\FcbProvider;
use App\Providers\PaymentProviders\IbanqProvider;
use App\HttpRepositories\Ibanq\IbanqHttpRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Фабрика провайдеров платежей с поддержкой мультитенантности.
 *
 * Для каждого клиента создаётся провайдер с его собственными credentials,
 * загруженными из client_provider_configs. Credentials расшифровываются
 * через Crypt::decrypt() внутри ClientProviderConfig::getDecryptedCredentials().
 *
 * Важно: каждый вызов forClient() создаёт новый экземпляр провайдера.
 * OAuth-токены IBANQ кэшируются per-client по ключу 'ibanq-token-{slug}'.
 */
final class PaymentProviderFactory
{
    /**
     * Создать провайдер для конкретного клиента и указанного банка.
     *
     * @throws BusinessException если для клиента нет активного конфига провайдера
     */
    public function forClient(Client $client, string $provider): PaymentProviderInterface
    {
        $bank = BankEnum::tryFrom($provider);

        if ($bank === null) {
            throw new \InvalidArgumentException("Unknown payment provider: '{$provider}'");
        }

        try {
            /** @var ClientProviderConfig $config */
            $config = ClientProviderConfig::query()
                ->where('client_id', $client->id)
                ->where('provider', $bank->value)
                ->where('is_active', true)
                ->firstOrFail();
        } catch (ModelNotFoundException) {
            throw new BusinessException(
                "No active provider config found for client [{$client->slug}] and provider [{$bank->value}]."
            );
        }

        $credentials = $config->getDecryptedCredentials();

        return match ($bank) {
            BankEnum::IBANQ => new IbanqProvider(
                new IbanqHttpRepository(
                    credentials: $credentials,
                    // Изолированный кэш токена для каждого клиента
                    tokenCacheKey: "ibanq-token-{$client->slug}",
                )
            ),
            BankEnum::FCB => new FcbProvider(
                fcbRepository: new FcbHttpRepository(
                    credentials: $credentials,
                ),
                debitAccounts: $credentials['debit_accounts'] ?? [],
            ),
            BankEnum::SINARA, BankEnum::MOSKOM, BankEnum::TINKOFF => new AgentPaymentProvider($bank),
        };
    }
}
