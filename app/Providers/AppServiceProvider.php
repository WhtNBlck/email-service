<?php

namespace App\Providers;

use App\Services\Email\Providers\ProviderManager;
use App\Support\ApplicationContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One authenticated application per request lifecycle.
        $this->app->scoped(ApplicationContext::class);

        // Provider adapters are stateless and resolved from config/email.php.
        $this->app->singleton(ProviderManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
