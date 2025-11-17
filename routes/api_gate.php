<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Route;



Route::prefix('payment')->group(function () {
    Route::post('/payments/requests', [PaymentRequestController::class, 'store']);
});
