<?php

declare(strict_types=1);

namespace App\Http\Controllers\Statement;

use App\Enums\StatementRequestStatusEnum;
use App\Http\Controllers\Controller;
use App\Models\StatementRequest;
use App\Models\StatementTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

/**
 * API for Telebank: poll completed statement reports and deliver Excel by email.
 * Auth: Gate Access-Token (same middleware as /api/gate).
 */
class TelebankReportRequestController extends Controller
{
    public function waiting(): JsonResponse
    {
        $items = $this->baseQuery()
            ->whereIn('status', [
                StatementRequestStatusEnum::NEW,
                StatementRequestStatusEnum::PROCESSING,
            ])
            ->orderBy('id')
            ->get()
            ->map(fn (StatementRequest $request) => $this->mapRequestSummary($request));

        return response()->json(['items' => $items]);
    }

    public function ready(): JsonResponse
    {
        $items = $this->baseQuery()
            ->where('status', StatementRequestStatusEnum::COMPLETED)
            ->whereNull('report_sent_at')
            ->orderBy('completed_at')
            ->orderBy('id')
            ->get()
            ->map(fn (StatementRequest $request) => $this->mapRequestSummary($request));

        return response()->json(['items' => $items]);
    }

    public function transactions(int $id): JsonResponse
    {
        $statementRequest = $this->findReportRequest($id);
        $statementRequest->load(['transactions', 'providerAccount']);

        return response()->json([
            'id' => $statementRequest->id,
            'transaction_id' => $statementRequest->transaction_id,
            'status' => $statementRequest->status->value,
            'delivery_email' => $statementRequest->delivery_email,
            'client_name' => $statementRequest->client_name,
            'account_name' => $statementRequest->account_name,
            'period_from' => $statementRequest->period_from->format('Y-m-d'),
            'period_to' => $statementRequest->period_to->format('Y-m-d'),
            'account' => $this->mapAccount($statementRequest),
            'transactions' => $statementRequest->transactions
                ->map(fn (StatementTransaction $tx) => $this->mapTransaction($tx))
                ->values()
                ->all(),
        ]);
    }

    public function markSent(int $id): JsonResponse
    {
        $statementRequest = $this->findReportRequest($id);

        if ($statementRequest->status !== StatementRequestStatusEnum::COMPLETED) {
            return response()->json([
                'error' => 'Statement request is not completed yet',
                'status' => $statementRequest->status->value,
            ], 409);
        }

        if ($statementRequest->report_sent_at !== null) {
            return response()->json([
                'id' => $statementRequest->id,
                'report_sent_at' => $statementRequest->report_sent_at->toIso8601String(),
                'already_sent' => true,
            ]);
        }

        $statementRequest->report_sent_at = Carbon::now();
        $statementRequest->save();

        return response()->json([
            'id' => $statementRequest->id,
            'report_sent_at' => $statementRequest->report_sent_at->toIso8601String(),
            'already_sent' => false,
        ]);
    }

    private function baseQuery()
    {
        return StatementRequest::query()
            ->forTelebankDelivery()
            ->with('providerAccount')
            ->withCount('transactions');
    }

    private function findReportRequest(int $id): StatementRequest
    {
        $statementRequest = StatementRequest::query()
            ->forTelebankDelivery()
            ->where('id', $id)
            ->first();

        if ($statementRequest === null) {
            abort(404);
        }

        return $statementRequest;
    }

    private function mapRequestSummary(StatementRequest $statementRequest): array
    {
        $statementRequest->loadMissing('providerAccount');

        return [
            'id' => $statementRequest->id,
            'transaction_id' => $statementRequest->transaction_id,
            'status' => $statementRequest->status->value,
            'source' => $statementRequest->source->value,
            'delivery_email' => $statementRequest->delivery_email,
            'period_from' => $statementRequest->period_from->format('Y-m-d'),
            'period_to' => $statementRequest->period_to->format('Y-m-d'),
            'account' => $this->mapAccount($statementRequest),
            'transactions_count' => (int) $statementRequest->transactions_count,
            'completed_at' => $statementRequest->completed_at?->toIso8601String(),
            'report_sent_at' => $statementRequest->report_sent_at?->toIso8601String(),
            'error_message' => $statementRequest->error_message,
        ];
    }

    private function mapAccount(StatementRequest $statementRequest): array
    {
        return [
            'provider' => $statementRequest->providerAccount->provider,
            'external_id' => $statementRequest->providerAccount->external_id,
            'currency' => $statementRequest->providerAccount->currency,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapTransaction(StatementTransaction $transaction): array
    {
        return [
            'external_transaction_id' => $transaction->external_transaction_id,
            'transaction_date' => $transaction->transaction_date->format('Y-m-d'),
            'value_date' => $transaction->value_date?->format('Y-m-d'),
            'doc_number' => $transaction->doc_number,
            'amount' => $transaction->amount,
            'currency' => $transaction->currency,
            'direction' => $transaction->direction,
            'balance_after' => $transaction->balance_after,
            'counterparty_name' => $transaction->counterparty_name,
            'counterparty_account' => $transaction->counterparty_account,
            'counterparty_swift' => $transaction->counterparty_swift,
            'counterparty_sort_code' => $transaction->counterparty_sort_code,
            'counterparty_inn' => $transaction->counterparty_inn,
            'counterparty_bik' => $transaction->counterparty_bik,
            'reference' => $transaction->reference,
            'reason_for_return' => $transaction->reason_for_return,
            'purpose' => $transaction->purpose,
            'bank_ref' => $transaction->bank_ref,
        ];
    }
}
