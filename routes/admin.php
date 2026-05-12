<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\VariableController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TranslatorController;
use App\Http\Controllers\Admin\TwoFactorSettingsController;
use App\Http\Controllers\Admin\TwoFactorChallengeController;
use App\Http\Controllers\Admin\ClientProviderConfigController;

Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {

    // 2FA Setup — auth required but NO 2fa.verified (to avoid redirect loop)
    Route::middleware(['auth:web'])->group(function () {
        Route::prefix('two-factor')->name('two-factor.')->group(function () {
            Route::get('setup', [TwoFactorSettingsController::class, 'index'])->name('setup');
            Route::post('enable', [TwoFactorSettingsController::class, 'enable'])->name('enable');
            Route::post('confirm', [TwoFactorSettingsController::class, 'confirm'])->name('confirm');
        });
    });

    // Protected admin routes — require auth + 2FA verification
    Route::middleware(['auth:web', '2fa.verified'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('home');
        Route::resource('roles', RoleController::class);
        Route::resource('wallet', WalletController::class);
        Route::resource('users', UserController::class);
        Route::resource('clients', ClientController::class);
        Route::post('clients/{client}/regenerate-key', [ClientController::class, 'regenerateKey'])
            ->name('clients.regenerate-key')
            ->middleware('can:clients_edit');
        Route::prefix('clients/{client}/configs')->name('clients.configs.')->middleware('can:clients_edit')->group(function () {
            Route::get('create', [ClientProviderConfigController::class, 'create'])->name('create');
            Route::post('/', [ClientProviderConfigController::class, 'store'])->name('store');
            Route::get('{config}/edit', [ClientProviderConfigController::class, 'edit'])->name('edit');
            Route::put('{config}', [ClientProviderConfigController::class, 'update'])->name('update');
            Route::delete('{config}', [ClientProviderConfigController::class, 'destroy'])->name('destroy');
        });
        Route::resource('translators', TranslatorController::class)
            ->only(['index', 'store']);
        Route::resource('variables', VariableController::class)
            ->only(['index', 'store']);

        Route::prefix('payments')->name('payments.')->group(static function () {
            Route::get('/', [PaymentController::class, 'index'])->name('index')->middleware('can:payments_access');

            Route::get('{payment}', [PaymentController::class, 'edit'])->name('edit')->middleware('can:payments_edit');
            Route::put('{payment}/payment-data', [PaymentController::class, 'updatePaymentData'])
                ->name('payment.update')->middleware('can:payments_update');
            Route::put('{payment}/beneficiary', [PaymentController::class, 'updateBeneficiary'])
                ->name('beneficiary_account.update')->middleware('can:payments_update');

            Route::post('{payment}/retry-validation', [PaymentController::class, 'retryValidation'])
                ->name('retryValidation')->middleware('can:payments_update');

            Route::post('{payment}/fail', [PaymentController::class, 'markAsFailed'])->name('markAsFailed')->middleware('can:payments_cancel');

            Route::post('bulk/approve', [PaymentController::class, 'bulkApprove'])->name('bulkApprove')->middleware('can:payments_approve');
            Route::post('bulk/cancel', [PaymentController::class, 'bulkCancel'])->name('bulkCancel')->middleware('can:payments_cancel');
        });

        // 2FA Settings (inside fully protected area)
        Route::prefix('two-factor')->name('two-factor.')->group(function () {
            Route::get('/', [TwoFactorSettingsController::class, 'index'])->name('settings');
            Route::delete('disable', [TwoFactorSettingsController::class, 'disable'])->name('disable');
            Route::post('recovery-codes', [TwoFactorSettingsController::class, 'regenerateRecoveryCodes'])->name('recovery-codes');
        });
    });

    // Guest auth routes
    Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    // 2FA Challenge (guest — user not yet fully logged in)
    Route::get('two-factor-challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('two-factor-challenge', [TwoFactorChallengeController::class, 'store'])->name('two-factor.challenge.store')->middleware('throttle:two-factor');
});
