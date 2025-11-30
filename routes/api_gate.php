<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Payment\PaymentRequestController;

Route::prefix('payments')->group(function () {
    Route::post('/request', [PaymentRequestController::class, 'store']);
});

Route::post('{payment}/approve', [PaymentController::class, 'approve'])->name('approve');

