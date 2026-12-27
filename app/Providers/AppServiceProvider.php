<?php

namespace App\Providers;

use App\Database\PatientMySqlConnector;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Online, wait for the database if it is still waking up
        if ($this->app->isProduction()) {
            $this->app->bind('db.connector.mysql', PatientMySqlConnector::class);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
