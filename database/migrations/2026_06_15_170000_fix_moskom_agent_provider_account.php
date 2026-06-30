<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $clientId = DB::table('clients')->where('slug', 'magma_mauritius')->value('id');
        if ($clientId === null) {
            return;
        }

        $moskomAccount = (string) config('services.agent_providers.moskom.account', '30111810300000058635');
        $moskomCurrency = strtoupper((string) config('services.agent_providers.moskom.currency', 'RUB'));

        $targetId = DB::table('provider_accounts')
            ->where('client_id', $clientId)
            ->where('provider', 'moskom')
            ->where('external_id', $moskomAccount)
            ->where('currency', $moskomCurrency)
            ->value('id');

        if ($targetId === null) {
            $targetId = DB::table('provider_accounts')->insertGetId([
                'client_id' => $clientId,
                'provider' => 'moskom',
                'source' => 'agent',
                'external_id' => $moskomAccount,
                'currency' => $moskomCurrency,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $legacyIds = DB::table('provider_accounts')
            ->where('client_id', $clientId)
            ->where('provider', 'moskom')
            ->where('external_id', '5555555555555555555')
            ->pluck('id');

        foreach ($legacyIds as $legacyId) {
            DB::table('statement_requests')
                ->where('provider_account_id', $legacyId)
                ->update(['provider_account_id' => $targetId]);

            DB::table('provider_accounts')->where('id', $legacyId)->delete();
        }
    }

    public function down(): void
    {
        // irreversible data fix
    }
};
