<?php

namespace App\Providers;

use App\Services\Ai\LlmGateway;
use App\Services\Ai\OpenRouterGateway;
use App\Support\WorkContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LlmGateway::class, OpenRouterGateway::class);
        $this->app->scoped(WorkContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
