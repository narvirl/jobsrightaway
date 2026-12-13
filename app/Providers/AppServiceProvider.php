<?php

namespace App\Providers;

use App\Services\KeywordDatabaseEngine;
use App\Services\VisitorCounter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->make(EngineManager::class)->extend('database', fn () => new KeywordDatabaseEngine);

        View::composer('components.layout', fn ($view) => $view->with('visitorCount', $this->app->make(VisitorCounter::class)->totalVisitors()));
    }
}
