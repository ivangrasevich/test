<?php

declare(strict_types=1);

namespace App\UseCases\Statements;

use App\HttpRepositories\Magma\MagmaHttpRepositoryInterface;
use App\HttpRepositories\Magma\Requests\NotifyStatementTransactionRequestDTO;
use App\Models\StatementTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendTransactionToMagmaUseCase
{
    public function __construct(
        private readonly MagmaHttpRepositoryInterface $magma,
    ) {}

    public function execute(int $transactionId): void
    {
        $updated = DB::table('statement_transactions')
            ->where('id', $transactionId)
            ->whereNull('sent_to_magma_at')
            ->update(['sent_to_magma_at' => Carbon::now()]);

        if ($updated === 0) {
            return;
        }

        $transaction = StatementTransaction::query()->with('providerAccount', 'statementRequest.client')
            ->findOrFail($transactionId);

        $statementRequest = $transaction->statementRequest;
        $client = $statementRequest->client;
        $token = $client->getWebhookAccessToken();

        if (empty($statementRequest->origin) || $token === null) {
            Log::warning('SendTransactionToMagmaUseCase: skipped — missing origin or webhook token', [
                'transaction_id' => $transactionId,
                'statement_request_id' => $statementRequest->id,
            ]);

            return;
        }

        try {
            $this->magma->notifyStatementTransaction(new NotifyStatementTransactionRequestDTO(
                origin: $statementRequest->origin,
                webhook_access_token: $token,
                transaction_id: $statementRequest->transaction_id,
                external_transaction_id: $transaction->external_transaction_id,
                provider: $transaction->providerAccount->provider,
                account: $transaction->providerAccount->external_id,
                currency: $transaction->currency,
                direction: $transaction->direction,
                amount: $transaction->amount,
                transaction_date: $transaction->transaction_date->format('Y-m-d'),
                counterparty_name: $transaction->counterparty_name,
                counterparty_inn: $transaction->counterparty_inn,
                reference: $transaction->reference,
                purpose: $transaction->purpose,
            ));
        } catch (\Throwable $e) {
            DB::table('statement_transactions')
                ->where('id', $transactionId)
                ->update(['sent_to_magma_at' => null]);

            throw $e;
        }
    }
}
