<?php

namespace App\Providers;

use App\Services\Ai\LlmGateway;
use App\Services\Ai\OpenRouterGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LlmGateway::class, OpenRouterGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
