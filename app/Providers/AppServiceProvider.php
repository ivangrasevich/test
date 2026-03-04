<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Payment;
use App\Services\RegisterService;
use App\Observers\PaymentObserver;
use App\Services\BankAccessService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\Services\PaymentProviderFactory;
use App\HttpRepositories\FCB\FcbHttpRepository;
use App\Providers\PaymentProviders\FcbProvider;
use App\Providers\PaymentProviders\IbanqProvider;
use App\HttpRepositories\Ibanq\IbanqHttpRepository;
use App\HttpRepositories\Magma\MagmaHttpRepository;
use App\HttpRepositories\FCB\FcbHttpRepositoryInterface;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;
use App\HttpRepositories\Magma\MagmaHttpRepositoryInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(IbanqHttpRepositoryInterface::class, static function ($app) {
            return new IbanqHttpRepository();
        });

        $this->app->bind(MagmaHttpRepositoryInterface::class, static function ($app) {
            return new MagmaHttpRepository();
        });

        $this->app->bind(FcbHttpRepositoryInterface::class, static function ($app) {
            return new FcbHttpRepository();
        });

        // Payment Providers
        $this->app->bind(IbanqProvider::class, function ($app) {
            return new IbanqProvider(
                $app->make(IbanqHttpRepositoryInterface::class)
            );
        });

        $this->app->bind(FcbProvider::class, function ($app) {
            return new FcbProvider(
                $app->make(FcbHttpRepositoryInterface::class)
            );
        });

        // Payment Provider Factory
        $this->app->singleton(PaymentProviderFactory::class, function ($app) {
            return new PaymentProviderFactory($app);
        });

        $this->singleton();
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        Payment::observe(PaymentObserver::class);

        Schema::defaultStringLength(191);
    }

    /**
     * @return void
     */
    private function singleton(): void
    {
        $this->app->singleton(RegisterService::class);
        $this->app->singleton(BankAccessService::class);
    }
}
