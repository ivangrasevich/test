<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\ClientProviderConfig;
use App\UseCases\Ibanq\SyncIbanqWalletsUseCase;
use Illuminate\Console\Command;
use Throwable;

class SyncIbanqWalletsCommand extends Command
{
    protected $signature = 'ibanq:sync-wallets {client? : Client slug (syncs all clients if omitted)}';

    protected $description = 'Sync IBANQ wallets into provider_accounts (one record per wallet × currency).';

    public function __construct(
        private readonly SyncIbanqWalletsUseCase $useCase,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $slug = $this->argument('client');

        if ($slug !== null) {
            $client = Client::query()->where('slug', $slug)->first();

            if ($client === null) {
                $this->error("Client [$slug] not found.");

                return self::FAILURE;
            }

            $this->syncClient($client);

            return self::SUCCESS;
        }

        ClientProviderConfig::query()
            ->with('client')
            ->where('provider', 'ibanq')
            ->where('is_active', true)
            ->each(fn (ClientProviderConfig $config) => $this->syncClient($config->client));

        return self::SUCCESS;
    }

    private function syncClient(Client $client): void
    {
        $this->info("Syncing wallets for [$client->slug]...");

        try {
            $count = $this->useCase->execute($client);
            $this->info("Done — $count account(s) synced for [$client->slug].");
        } catch (Throwable $e) {
            $this->error("Failed [$client->slug]: {$e->getMessage()}");
        }
    }
}
