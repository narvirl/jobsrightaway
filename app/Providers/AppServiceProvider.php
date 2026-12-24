<?php

namespace App\Providers;

use App\Services\KeywordDatabaseEngine;
use App\Services\LandingPages;
use App\Services\PatientMySqlConnector;
use App\Services\VisitorCounter;
use Illuminate\Contracts\Validation\UncompromisedVerifier;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\NotPwnedVerifier;
use Illuminate\Validation\Rules\Password;
use Laravel\Scout\EngineManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(LandingPages::class);
        $this->app->bind(UncompromisedVerifier::class, fn ($app) => new NotPwnedVerifier($app[Factory::class], timeout: 3));
        $this->app->bind('db.connector.mysql', PatientMySqlConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->make(EngineManager::class)->extend('database', fn () => new KeywordDatabaseEngine);

        // Refuses passwords found in known leaks ("password", "12345678"). Only the first five characters of the
        // password's hash leave the server, and sign-up still works when the leak list can't be reached.
        Password::defaults(fn () => Password::min(8)->uncompromised());

        View::composer('components.layout', fn ($view) => $view->with('visitorCount', $this->app->make(VisitorCounter::class)->totalVisitors()));
    }
}
