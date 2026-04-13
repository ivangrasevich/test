<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Models\Client;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Contracts\View\Factory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Foundation\Application;
use App\Http\Requests\Admin\Clients\CreateClientRequest;
use App\Http\Requests\Admin\Clients\UpdateClientRequest;

class ClientController extends AdminController
{
    protected string $module = 'clients';

    public function index(): Factory|View|Application
    {
        return $this->view('admin.views.clients.index');
    }

    public function create(): Factory|View|Application
    {
        return $this->view('admin.views.clients.store');
    }

    public function store(CreateClientRequest $request): RedirectResponse
    {
        $inputs = $request->validated();

        $rawKey = bin2hex(random_bytes(32));
        $inputs['access_key'] = hash('sha256', $rawKey);

        Client::query()->create($inputs);

        // Ключ показывается только один раз — сохраните его и передайте команде
        session()->flash('generated_access_key', $rawKey);

        $this->notify()->addCreated($this->module);

        return redirect()->route('admin.' . $this->module . '.index');
    }

    public function edit(Client $client): Factory|View|Application
    {
        return $this->view('admin.views.clients.update', [
            'model' => $client->load('providerConfigs'),
        ]);
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $inputs = $request->validated();

        $webhookToken = $inputs['webhook_access_token'] ?? '';
        $webhookSecret = $webhookToken !== ''
            ? Crypt::encrypt($webhookToken)
            : $client->webhook_secret; // пустое поле = оставить текущий токен

        $client->update([
            'name'           => $inputs['name'],
            'slug'           => $inputs['slug'],
            'is_active'      => (bool) ($inputs['is_active'] ?? false),
            'webhook_secret' => $webhookSecret,
            'settings'       => [
                'webhook_path' => $inputs['webhook_path'] ?? null,
            ],
        ]);

        $this->notify()->addUpdated($this->module);

        return redirect()->route('admin.' . $this->module . '.index');
    }

    public function destroy(Client $client): RedirectResponse
    {
        try {
            $client->delete();
            $this->notify()->addDeleted($this->module);
        } catch (QueryException) {
            $this->notify()->addError('Cannot delete client: it has linked payments or beneficiaries.');
        }

        return redirect()->route('admin.' . $this->module . '.index');
    }

    public function regenerateKey(Client $client): RedirectResponse
    {
        $rawKey = bin2hex(random_bytes(32));
        $client->access_key = hash('sha256', $rawKey);
        $client->save();

        session()->flash('generated_access_key', $rawKey);

        $this->notify()->addUpdated($this->module);

        return redirect()->route('admin.' . $this->module . '.edit', $client);
    }
}
