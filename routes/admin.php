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
                Route::get('/', [PaymentController::class, 'index'])->name('index');
                Route::get('{payment_id}', [PaymentController::class, 'show'])->name('show');
                Route::get('{payment_id}/edit', [PaymentController::class, 'edit'])->name('edit');
                Route::put('{payment_id}', [PaymentController::class, 'update'])->name('update');
                Route::post('{payment_id}/approve', [PaymentController::class, 'approve'])->name('approve');
            });
    });

Route::get('login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('login', [AuthController::class, 'login']);
Route::post('logout', [AuthController::class, 'logout'])->name('logout');

});
