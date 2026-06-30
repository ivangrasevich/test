<?php

declare(strict_types=1);

use App\Http\Controllers\Statement\TelebankReportRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('report-requests')->group(function () {
    Route::get('/waiting', [TelebankReportRequestController::class, 'waiting']);
    Route::get('/ready', [TelebankReportRequestController::class, 'ready']);
    Route::get('/{id}/transactions', [TelebankReportRequestController::class, 'transactions'])
        ->whereNumber('id');
    Route::post('/{id}/sent', [TelebankReportRequestController::class, 'markSent'])
        ->whereNumber('id');
});
