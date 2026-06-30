<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\BankEnum;
use App\Models\Client;
use App\Models\ProviderAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\ClientProviderConfig;
use Illuminate\Support\Facades\Crypt;

/**
 * Инициализирует клиента Magma Mauritius, его провайдер-конфиги и webhook-настройки.
 *
 * Запустить после миграций:
 *   php artisan db:seed --class=ClientSeeder
 *
 * Идемпотентен: повторный запуск только обновляет данные, не создаёт дублей.
 */
class ClientSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedMagmaMauritius();
    }

    private function seedMagmaMauritius(): void
    {
        $gateKey = (string) config('services.gate.access_key', '');

        if (empty($gateKey)) {
            $this->command->error('ClientSeeder: GATE_ACCESS_KEY is not set. Skipping Magma Mauritius client creation.');

            return;
        }

        $webhookToken = (string) config('services.magma.access_key', '');

        $client = Client::query()->updateOrCreate(
            ['slug' => 'magma_mauritius'],
            [
                'name'           => 'Magma Mauritius',
                'access_key'     => hash('sha256', $gateKey),
                'is_active'      => true,
                'webhook_path'   => config('services.magma.webhook_path'),
                'webhook_secret' => $webhookToken !== '' ? Crypt::encrypt($webhookToken) : null,
            ]
        );

        // Бэкфилл существующих записей без client_id
        DB::table('magma_payment_requests')->whereNull('client_id')->update(['client_id' => $client->id]);
        DB::table('payments')->whereNull('client_id')->update(['client_id' => $client->id]);
        DB::table('beneficiaries')->whereNull('client_id')->update(['client_id' => $client->id]);
        DB::table('beneficiary_accounts')->whereNull('client_id')->update(['client_id' => $client->id]);

        // IBANQ credentials
        ClientProviderConfig::query()->updateOrCreate(
            ['client_id' => $client->id, 'provider' => 'ibanq'],
            [
                'environment' => app()->isProduction() ? 'production' : 'sandbox',
                'is_active'   => true,
                'credentials' => Crypt::encrypt(json_encode([
                    'domain_api'    => config('services.ibanq.domain_api'),
                    'username'      => config('services.ibanq.username'),
                    'password'      => config('services.ibanq.password'),
                    'client_id'     => config('services.ibanq.client_id'),
                    'client_secret' => config('services.ibanq.client_secret'),
                ])),
            ]
        );

        // FCB credentials
        ClientProviderConfig::query()->updateOrCreate(
            ['client_id' => $client->id, 'provider' => 'fcb'],
            [
                'environment' => app()->isProduction() ? 'production' : 'sandbox',
                'is_active'   => true,
                'credentials' => Crypt::encrypt(json_encode([
                    'base_url'       => config('services.fcb.base_url'),
                    'debit_accounts' => [
                        'ZAR'     => config('services.fcb.debit_accounts.ZAR'),
                        'EUR'     => config('services.fcb.debit_accounts.EUR'),
                        'USD'     => config('services.fcb.debit_accounts.USD'),
                        'GBP'     => config('services.fcb.debit_accounts.GBP'),
                        'USD_ALT' => config('services.fcb.debit_accounts.USD_ALT'),
                        'EUR_ALT' => config('services.fcb.debit_accounts.EUR_ALT'),
                    ],
                ])),
            ]
        );

        foreach (['sinara', 'moskom'] as $agentProvider) {
            ClientProviderConfig::query()->updateOrCreate(
                ['client_id' => $client->id, 'provider' => $agentProvider],
                [
                    'environment' => app()->isProduction() ? 'production' : 'sandbox',
                    'is_active'   => true,
                    'credentials' => Crypt::encrypt(json_encode([])),
                ]
            );
        }

        $this->seedAgentProviderAccounts($client);

        $this->command->info("ClientSeeder: Magma Mauritius seeded (client_id={$client->id}).");
    }

    private function seedAgentProviderAccounts(Client $client): void
    {
        foreach (config('services.agent_providers', []) as $provider => $settings) {
            if (! is_array($settings)) {
                continue;
            }

            $account = trim((string) ($settings['account'] ?? ''));
            $currency = strtoupper(trim((string) ($settings['currency'] ?? 'RUB')));

            if ($account === '') {
                continue;
            }

            $bank = BankEnum::tryFrom($provider);
            if ($bank === null) {
                continue;
            }

            ProviderAccount::query()->updateOrCreate(
                [
                    'client_id' => $client->id,
                    'provider' => $provider,
                    'external_id' => $account,
                    'currency' => $currency,
                ],
                [
                    'source' => $bank->source(),
                    'is_active' => true,
                ]
            );
        }

        $this->reassignLegacyMoskomTestAccount($client);
    }

    private function reassignLegacyMoskomTestAccount(Client $client): void
    {
        $correctAccount = (string) config('services.agent_providers.moskom.account', '30111810300000058635');
        $correctCurrency = strtoupper((string) config('services.agent_providers.moskom.currency', 'RUB'));

        $target = ProviderAccount::query()
            ->where('client_id', $client->id)
            ->where('provider', 'moskom')
            ->where('external_id', $correctAccount)
            ->where('currency', $correctCurrency)
            ->first();

        $legacy = ProviderAccount::query()
            ->where('client_id', $client->id)
            ->where('provider', 'moskom')
            ->where('external_id', '5555555555555555555')
            ->first();

        if ($target === null || $legacy === null) {
            return;
        }

        DB::table('statement_requests')
            ->where('provider_account_id', $legacy->id)
            ->update(['provider_account_id' => $target->id]);

        $legacy->delete();
    }
}
