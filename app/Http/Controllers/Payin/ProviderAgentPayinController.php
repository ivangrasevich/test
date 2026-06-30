<?php

declare(strict_types=1);

namespace App\Http\Controllers\Payin;

use App\Enums\BankEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payin\StoreAgentPayinRequest;
use App\Models\Client;
use App\Models\PayinTransaction;
use App\Models\ProviderAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class ProviderAgentPayinController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');
        $limit = min(max((int) $request->query('limit', 50), 1), 200);

        $items = PayinTransaction::query()
            ->with('providerAccount')
            ->where('client_id', $client->id)
            ->whereNull('consumed_at')
            ->orderBy('id')
            ->limit($limit)
            ->get()
            ->map(fn (PayinTransaction $payin): array => $this->formatItem($payin));

        return response()->json(['items' => $items]);
    }

    public function store(StoreAgentPayinRequest $request): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        try {
            $result = $this->receive($client, $request->validated());
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'status' => 'accepted',
            'id' => $result['payin']->id,
            'duplicate' => ! $result['created'],
        ], Response::HTTP_ACCEPTED);
    }

    public function ack(Request $request, int $id): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        try {
            $payin = DB::transaction(function () use ($client, $id): PayinTransaction {
                /** @var PayinTransaction|null $payin */
                $payin = PayinTransaction::query()
                    ->where('id', $id)
                    ->where('client_id', $client->id)
                    ->lockForUpdate()
                    ->first();

                if ($payin === null) {
                    throw new RuntimeException(sprintf('PayIn #%d not found.', $id));
                }

                if ($payin->consumed_at === null) {
                    $payin->consumed_at = Carbon::now();
                    $payin->save();
                }

                return $payin;
            });
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'status' => 'consumed',
            'id' => $payin->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{payin: PayinTransaction, created: bool}
     */
    private function receive(Client $client, array $data): array
    {
        $provider = (string) $data['provider'];
        $account = (string) $data['account'];
        $currency = strtoupper((string) $data['currency']);

        $bank = BankEnum::tryFrom($provider);
        if ($bank === null || ! $bank->isAgent()) {
            throw new RuntimeException(sprintf('Provider "%s" is not agent-processed.', $provider));
        }

        $providerAccount = ProviderAccount::query()
            ->where('client_id', $client->id)
            ->where('provider', $provider)
            ->where('external_id', $account)
            ->where('currency', $currency)
            ->where('is_active', true)
            ->first();

        if ($providerAccount === null) {
            throw new RuntimeException(sprintf(
                'Provider account not found for %s / %s / %s.',
                $provider,
                $account,
                $currency
            ));
        }

        $existing = PayinTransaction::query()
            ->where('provider_account_id', $providerAccount->id)
            ->where('external_transaction_id', (string) $data['external_transaction_id'])
            ->first();

        if ($existing !== null) {
            return ['payin' => $existing, 'created' => false];
        }

        $attributes = [
            'client_id' => $client->id,
            'provider_account_id' => $providerAccount->id,
            'source_transaction_id' => (string) $data['transaction_id'],
            'external_transaction_id' => (string) $data['external_transaction_id'],
            'currency' => $currency,
            'amount' => (int) $data['amount'],
            'transaction_date' => Carbon::parse((string) $data['transaction_date'])->toDateString(),
            'counterparty_name' => $data['counterparty_name'] ?? null,
            'reference' => $data['reference'] ?? null,
            'purpose' => $data['purpose'] ?? null,
        ];

        if (Schema::hasColumn('payin_transactions', 'beneficiary_virtual_account')) {
            $attributes['beneficiary_virtual_account'] = $data['beneficiary_virtual_account'] ?? null;
        }

        $payin = PayinTransaction::query()->create($attributes);

        return ['payin' => $payin, 'created' => true];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatItem(PayinTransaction $payin): array
    {
        $account = $payin->providerAccount;

        $item = [
            'id' => $payin->id,
            'transaction_id' => $payin->source_transaction_id,
            'external_transaction_id' => $payin->external_transaction_id,
            'provider' => $account->provider,
            'account' => $account->external_id,
            'currency' => $payin->currency,
            'direction' => 'credit',
            'amount' => $payin->amount,
            'transaction_date' => $payin->transaction_date->format('Y-m-d'),
            'counterparty_name' => $payin->counterparty_name,
            'reference' => $payin->reference,
            'purpose' => $payin->purpose,
        ];

        if (Schema::hasColumn('payin_transactions', 'beneficiary_virtual_account')) {
            $item['beneficiary_virtual_account'] = $payin->beneficiary_virtual_account;
        }

        return $item;
    }
}
