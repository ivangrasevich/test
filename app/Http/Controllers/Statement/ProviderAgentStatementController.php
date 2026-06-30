<?php

declare(strict_types=1);

namespace App\Http\Controllers\Statement;

use App\DTOs\Statement\StatementTransactionData;
use App\Enums\StatementRequestStatusEnum;
use App\Enums\StatementSourceEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Statement\AgentStatementCompleteRequest;
use App\Models\Client;
use App\Models\StatementRequest;
use App\UseCases\Statements\SaveStatementTransactionsUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderAgentStatementController extends Controller
{
    public function getStatements(Request $request): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        $items = StatementRequest::query()->with('providerAccount')
            ->where('client_id', $client->id)
            ->where('source', StatementSourceEnum::AGENT)
            ->where('status', StatementRequestStatusEnum::NEW)
            ->get()
            ->map(fn (StatementRequest $sr) => [
                'id' => $sr->id,
                'transaction_id' => $sr->transaction_id,
                'status' => $sr->status,
                'delivery_email' => $sr->delivery_email,
                'period_from' => $sr->period_from->format('Y-m-d'),
                'period_to' => $sr->period_to->format('Y-m-d'),
                'account' => [
                    'provider' => $sr->providerAccount->provider,
                    'external_id' => $sr->providerAccount->external_id,
                    'currency' => $sr->providerAccount->currency,
                ],
            ]);

        return response()->json(['items' => $items]);
    }

    public function ack(Request $request, int $id): JsonResponse
    {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        $updated = DB::transaction(function () use ($id, $client) {
            $statementRequest = StatementRequest::query()
                ->where('id', $id)
                ->where('source', StatementSourceEnum::AGENT)
                ->where('client_id', $client->id)
                ->lockForUpdate()
                ->first();

            if ($statementRequest === null) {
                return null;
            }

            if ($statementRequest->status !== StatementRequestStatusEnum::NEW) {
                return $statementRequest->status;
            }

            $statementRequest->status = StatementRequestStatusEnum::PROCESSING;
            $statementRequest->save();

            return $statementRequest->status;
        });

        if ($updated === null) {
            abort(404);
        }

        if ($updated !== StatementRequestStatusEnum::PROCESSING) {
            return response()->json(['error' => 'Task already taken or completed'], 409);
        }

        return response()->json(['status' => StatementRequestStatusEnum::PROCESSING]);
    }

    public function complete(
        AgentStatementCompleteRequest $request,
        int $id,
        SaveStatementTransactionsUseCase $saveUseCase,
    ): JsonResponse {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        $statementRequest = StatementRequest::query()
            ->where('id', $id)
            ->where('source', StatementSourceEnum::AGENT)
            ->where('client_id', $client->id)
            ->first();

        if ($statementRequest === null) {
            abort(404);
        }

        if (in_array($statementRequest->status, [
            StatementRequestStatusEnum::COMPLETED,
            StatementRequestStatusEnum::FAILED,
        ], true)) {
            return response()->json(['status' => $statementRequest->status]);
        }

        if ($statementRequest->status !== StatementRequestStatusEnum::PROCESSING) {
            return response()->json(['error' => 'Statement request is not in processing state'], 409);
        }

        $data = $request->validated();

        if ($data['status'] === StatementRequestStatusEnum::FAILED->value) {
            $statementRequest->status = StatementRequestStatusEnum::FAILED;
            $statementRequest->error_message = $data['error_message'] ?? $data['error_code'] ?? 'Unknown error';
            $statementRequest->save();

            return response()->json(['status' => StatementRequestStatusEnum::FAILED]);
        }

        $transactions = StatementTransactionData::collect($data['data']['transactions']);
        $saveUseCase->execute(
            $statementRequest,
            $transactions,
            $data['data']['client_name'] ?? null,
            $data['data']['account_name'] ?? null,
        );

        return response()->json(['status' => StatementRequestStatusEnum::COMPLETED]);
    }
}
