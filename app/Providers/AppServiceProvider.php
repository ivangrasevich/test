<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Payment;
use App\Services\RegisterService;
use App\Observers\PaymentObserver;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\Services\PaymentProviderFactory;
use App\HttpRepositories\Magma\MagmaHttpRepository;
use App\HttpRepositories\Magma\MagmaHttpRepositoryInterface;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // MagmaHttpRepository используется для нотификаций — биндим глобально,
        // так как у него нет per-client credentials.
        $this->app->bind(MagmaHttpRepositoryInterface::class, static function () {
            return new MagmaHttpRepository();
        });

        // PaymentProviderFactory — singleton, создаёт провайдеры через forClient().
        // IbanqHttpRepository и FcbHttpRepository больше не биндятся глобально:
        // они создаются фабрикой с per-client credentials из ClientProviderConfig.
        $this->app->singleton(PaymentProviderFactory::class);

        $this->app->singleton(RegisterService::class);
    }

    public function boot(): void
    {
        Payment::observe(PaymentObserver::class);

        Schema::defaultStringLength(191);
    }
}
