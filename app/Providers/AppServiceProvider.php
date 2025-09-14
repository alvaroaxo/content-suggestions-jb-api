<?php

namespace App\Providers;

use App\Services\Suggestions\OpenAIService;
use Illuminate\Support\ServiceProvider;
use App\Services\Suggestions\SuggestionProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind default suggestion provider for DI if requested.
        $this->app->bind(SuggestionProvider::class, function ($app) {
            return $app->make(OpenAIService::class);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
