<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use App\Enums\BankEnum;
use Illuminate\Contracts\View\View;
use App\Models\ClientProviderConfig;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\Foundation\Application;
use App\Http\Requests\Admin\ClientProviderConfigs\CreateClientProviderConfigRequest;
use App\Http\Requests\Admin\ClientProviderConfigs\UpdateClientProviderConfigRequest;

class ClientProviderConfigController extends AdminController
{
    protected string $module = 'clients';

    public function create(Client $client): Factory|View|Application
    {
        return $this->view('admin.views.client_provider_configs.store', [
            'client'    => $client,
            'providers' => BankEnum::cases(),
        ]);
    }

    public function store(CreateClientProviderConfigRequest $request, Client $client): RedirectResponse
    {
        $inputs = $request->validated();

        ClientProviderConfig::query()->updateOrCreate(
            ['client_id' => $client->id, 'provider' => $inputs['provider']],
            [
                'environment' => $inputs['environment'],
                'is_active'   => (bool) ($inputs['is_active'] ?? false),
                'credentials' => Crypt::encrypt(json_encode(
                    $this->buildCredentials($inputs['provider'], $inputs)
                )),
            ]
        );

        $this->notify()->addCreated('provider config');

        return redirect()->route('admin.clients.edit', $client);
    }

    public function edit(Client $client, ClientProviderConfig $config): Factory|View|Application
    {
        return $this->view('admin.views.client_provider_configs.update', [
            'client'      => $client,
            'model'       => $config,
            'credentials' => $config->getDecryptedCredentials(),
            'providers'   => BankEnum::cases(),
        ]);
    }

    public function update(UpdateClientProviderConfigRequest $request, Client $client, ClientProviderConfig $config): RedirectResponse
    {
        $inputs = $request->validated();

        $config->update([
            'environment' => $inputs['environment'],
            'is_active'   => (bool) ($inputs['is_active'] ?? false),
            'credentials' => Crypt::encrypt(json_encode(
                $this->buildCredentials($config->provider, $inputs)
            )),
        ]);

        $this->notify()->addUpdated('provider config');

        return redirect()->route('admin.clients.edit', $client);
    }

    public function destroy(Client $client, ClientProviderConfig $config): RedirectResponse
    {
        $config->delete();

        $this->notify()->addDeleted('provider config');

        return redirect()->route('admin.clients.edit', $client);
    }

    private function buildCredentials(string $provider, array $inputs): array
    {
        return match ($provider) {
            BankEnum::IBANQ->value => [
                'domain_api'    => $inputs['domain_api'] ?? '',
                'username'      => $inputs['username'] ?? '',
                'password'      => $inputs['password'] ?? '',
                'client_id'     => $inputs['oauth_client_id'] ?? '',
                'client_secret' => $inputs['oauth_client_secret'] ?? '',
            ],
            BankEnum::FCB->value => [
                'base_url'       => $inputs['base_url'] ?? '',
                'debit_accounts' => [
                    'ZAR'     => $inputs['debit_ZAR'] ?? '',
                    'EUR'     => $inputs['debit_EUR'] ?? '',
                    'USD'     => $inputs['debit_USD'] ?? '',
                    'GBP'     => $inputs['debit_GBP'] ?? '',
                    'USD_ALT' => $inputs['debit_USD_ALT'] ?? '',
                    'EUR_ALT' => $inputs['debit_EUR_ALT'] ?? '',
                ],
            ],
            default => [],
        };
    }
}
