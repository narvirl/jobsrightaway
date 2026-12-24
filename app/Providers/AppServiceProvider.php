<?php

namespace App\Providers;

use App\Services\KeywordDatabaseEngine;
use App\Services\LandingPages;
use App\Services\PatientMySqlConnector;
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
        $this->app->scoped(LandingPages::class);
        $this->app->bind('db.connector.mysql', PatientMySqlConnector::class);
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
