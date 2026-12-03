<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\AppareilDeConfiance;
use Illuminate\Auth\Events\Login;

/**
 * Toute connexion parent (panel /parent ou /admin) rend l'appareil de confiance.
 */
class MarquerAppareilDeConfiance
{
    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            AppareilDeConfiance::marquer($event->user);
        }
    }
}
