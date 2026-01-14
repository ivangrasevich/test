<?php
declare(strict_types=1);

namespace App\Providers;

use App\Models\Payment;
use App\Services\RegisterService;
use App\Observers\PaymentObserver;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\HttpRepositories\Ibanq\IbanqHttpRepository;
use App\HttpRepositories\Magma\MagmaHttpRepository;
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
    }
}
