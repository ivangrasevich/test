<?php
declare(strict_types=1);

namespace App\Providers;

use App\Services\RegisterService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use App\HttpRepositories\Ibanq\IbanqHttpRepository;
use App\HttpRepositories\Ibanq\LocalIbamqHttpRepository;
use App\HttpRepositories\Ibanq\IbanqHttpRepositoryInterface;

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
//            if (config('app.env') === 'production') {
                return new IbanqHttpRepository();
//            }
//
//            return new LocalIbamqHttpRepository();
        });

        $this->singleton();
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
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
