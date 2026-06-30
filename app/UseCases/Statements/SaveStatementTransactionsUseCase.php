<?php

declare(strict_types=1);

namespace App\UseCases\Statements;

use App\DTOs\Statement\StatementTransactionData;
use App\Enums\StatementRequestStatusEnum;
use App\Jobs\Statements\SendTransactionToMagmaJob;
use App\Models\StatementRequest;
use App\Models\StatementTransaction;
use Illuminate\Support\Carbon;

class SaveStatementTransactionsUseCase
{
    /** @param StatementTransactionData[] $transactions */
    public function execute(
        StatementRequest $statementRequest,
        array $transactions,
        ?string $clientName = null,
        ?string $accountName = null,
    ): void {
        $providerAccountId = $statementRequest->provider_account_id;
        $now = Carbon::now();

        foreach ($transactions as $tx) {
            $transaction = StatementTransaction::query()->firstOrNew([
                'provider_account_id' => $providerAccountId,
                'external_transaction_id' => $tx->external_transaction_id,
            ]);

            $wasNew = ! $transaction->exists;

            $transaction->fill([
                'statement_request_id' => $statementRequest->id,
                'transaction_date' => $tx->transaction_date,
                'value_date' => $tx->value_date,
                'doc_number' => $tx->doc_number,
                'amount' => $tx->amount,
                'currency' => $tx->currency ?? $statementRequest->providerAccount->currency,
                'direction' => $tx->direction,
                'balance_after' => $tx->balance_after,
                'counterparty_name' => $tx->counterparty_name,
                'counterparty_account' => $tx->counterparty_account,
                'counterparty_swift' => $tx->counterparty_swift,
                'counterparty_sort_code' => $tx->counterparty_sort_code,
                'counterparty_inn' => $tx->counterparty_inn,
                'counterparty_bik' => $tx->counterparty_bik,
                'reference' => $tx->reference,
                'reason_for_return' => $tx->reason_for_return,
                'purpose' => $tx->purpose,
                'bank_ref' => $tx->bank_ref,
            ]);

            if ($wasNew) {
                $transaction->created_at = $now;
            }

            $transaction->save();

            if ($wasNew && $statementRequest->auto_send_to_magma) {
                SendTransactionToMagmaJob::dispatch($transaction->id);
            }
        }

        $statementRequest->status = StatementRequestStatusEnum::COMPLETED;
        $statementRequest->completed_at = $now;

        if ($clientName !== null && $clientName !== '') {
            $statementRequest->client_name = $clientName;
        }

        if ($accountName !== null && $accountName !== '') {
            $statementRequest->account_name = $accountName;
        }

        $statementRequest->save();
    }
}
