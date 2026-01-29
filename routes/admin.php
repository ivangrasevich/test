<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\VariableController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TranslatorController;

Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {

    Route::middleware(['auth:web'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('home');
        Route::resource('roles', RoleController::class);
        Route::resource('wallet', WalletController::class);
        Route::resource('users', UserController::class);
        Route::resource('translators', TranslatorController::class)
            ->only(['index', 'store']);
        Route::resource('variables', VariableController::class)
            ->only(['index', 'store']);

        Route::prefix('payments')->name('payments.')->group(static function () {
            Route::get('/', [PaymentController::class, 'index'])->name('index')->middleware('can:payments_access');

            Route::get('{payment}', [PaymentController::class, 'edit'])->name('edit')->middleware('can:payments_edit');
            Route::put('{payment}/beneficiary', [PaymentController::class, 'updatePaymentData'])
                ->name('payment.update')->middleware('can:payments_update');
            Route::put('{payment}/beneficiary-account', [PaymentController::class, 'updateBeneficiaryAccount'])
                ->name('beneficiary_account.update')->middleware('can:payments_update');

            Route::post('bulk/approve', [PaymentController::class, 'bulkApprove'])->name('bulkApprove')->middleware('can:payments_approve');
            Route::post('bulk/cancel', [PaymentController::class, 'bulkCancel'])->name('bulkCancel')->middleware('can:payments_cancel');
        });
    });

    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

});
