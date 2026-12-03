<?php

namespace App\Providers;

use App\Ai\Commands\ExtraireProgrammeCommand;
use App\Exercises\RegistreTypes;
use Illuminate\Support\ServiceProvider;
use Laravel\Ai\Contracts\Agent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(RegistreTypes::class);

        $this->enregistrerCommandesIa();
    }

    /**
     * Les commandes IA (app/Ai) ne sont chargées que si laravel/ai est installé,
     * c'est-à-dire jamais en production (`composer install --no-dev`).
     */
    private function enregistrerCommandesIa(): void
    {
        if (! $this->app->runningInConsole() || ! interface_exists(Agent::class)) {
            return;
        }

        $this->commands([
            ExtraireProgrammeCommand::class,
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
