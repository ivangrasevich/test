<?php

declare(strict_types=1);

use App\Http\Controllers\Payment\PaymentRequestController;
use App\Http\Controllers\Statement\ProviderAgentStatementController;
use App\Http\Controllers\Statement\StatementRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('payments')->group(function () {
    Route::post('/request', [PaymentRequestController::class, 'store']);
});

Route::prefix('statements')->group(function () {
    Route::post('/request', [StatementRequestController::class, 'store']);
});

Route::prefix('provider-agent/statements')->group(function () {
    Route::get('/', [ProviderAgentStatementController::class, 'getStatements']);
    Route::post('/{id}/ack', [ProviderAgentStatementController::class, 'ack']);
    Route::post('/{id}/complete', [ProviderAgentStatementController::class, 'complete']);
});
