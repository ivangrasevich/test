<?php

declare(strict_types=1);

namespace App\Http\Controllers\Statement;

use App\DTOs\Statement\CreateStatementRequestData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Statement\StoreStatementRequest;
use App\Models\Client;
use App\UseCases\Statements\CreateStatementRequestUseCase;
use Illuminate\Http\JsonResponse;

class StatementRequestController extends Controller
{
    public function store(
        StoreStatementRequest $request,
        CreateStatementRequestUseCase $useCase,
    ): JsonResponse {
        /** @var Client $client */
        $client = $request->attributes->get('client');

        $statementRequest = $useCase->execute(
            $client,
            CreateStatementRequestData::from([
                ...$request->validated(),
                'origin' => $request->header('Origin'),
            ]),
        );

        return response()->json([
            'id' => $statementRequest->id,
            'status' => $statementRequest->status,
        ], 201);
    }
}
