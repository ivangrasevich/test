<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\ClientProviderConfig;
use Illuminate\Support\Facades\Crypt;

/**
 * Инициализирует клиента Botswana, его провайдер-конфиги и webhook-настройки.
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
        $this->seedBotswana();
    }

    private function seedBotswana(): void
    {
        $gateKey = (string) config('services.gate.access_key', '');

        if (empty($gateKey)) {
            $this->command->error('ClientSeeder: GATE_ACCESS_KEY is not set. Skipping Botswana client creation.');

            return;
        }

        $webhookToken = (string) config('services.magma.access_key', '');

        // Создаём клиента или обновляем если уже существует
        $client = Client::query()->updateOrCreate(
            ['slug' => 'botswana'],
            [
                'name'           => 'Botswana',
                'access_key'     => hash('sha256', $gateKey),
                'is_active'      => true,
                'webhook_secret' => $webhookToken !== '' ? Crypt::encrypt($webhookToken) : null,
                'settings'       => [
                    'webhook_path' => config('services.magma.webhook_path'),
                ],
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

        $this->command->info("ClientSeeder: Botswana seeded (client_id={$client->id}).");
    }
}
