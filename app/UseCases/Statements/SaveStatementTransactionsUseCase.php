<?php

declare(strict_types=1);

namespace App\UseCases\Statements;

use App\DTOs\Statement\StatementTransactionData;
use App\Enums\StatementRequestStatusEnum;
use App\Jobs\Statements\SendTransactionToMagmaJob;
use App\Models\StatementRequest;
use App\Models\StatementTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SaveStatementTransactionsUseCase
{
    /** @param StatementTransactionData[] $transactions */
    public function execute(StatementRequest $statementRequest, array $transactions): void
    {
        $providerAccountId = $statementRequest->provider_account_id;
        $now = Carbon::now();

        foreach ($transactions as $tx) {
            $inserted = DB::table('statement_transactions')->insertOrIgnore([
                'provider_account_id' => $providerAccountId,
                'statement_request_id' => $statementRequest->id,
                'external_transaction_id' => $tx->external_transaction_id,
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
                'created_at' => $now,
            ]);

            if ($inserted && $statementRequest->auto_send_to_magma) {
                $transaction = StatementTransaction::query()->where('provider_account_id', $providerAccountId)
                    ->where('external_transaction_id', $tx->external_transaction_id)
                    ->first();

                if ($transaction) {
                    SendTransactionToMagmaJob::dispatch($transaction->id);
                }
            }
        }

        $statementRequest->status = StatementRequestStatusEnum::COMPLETED;
        $statementRequest->completed_at = $now;
        $statementRequest->save();
    }
}
