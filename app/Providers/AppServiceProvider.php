<?php

namespace App\Providers;

use App\Exercises\RegistreGenerateurs;
use App\Jeux\Catalogue;
use App\Exercises\RegistreTypes;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RegistreTypes::class);
        $this->app->singleton(RegistreGenerateurs::class);
        $this->app->singleton(Catalogue::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
