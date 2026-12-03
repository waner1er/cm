<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Un appareil devient « de confiance » dès qu'un parent s'y connecte une fois.
 * Les profils de ses enfants y sont alors proposés à l'écran d'accueil.
 *
 * Le cookie est chiffré et signé par le middleware EncryptCookies : il ne peut pas être forgé.
 */
class AppareilDeConfiance
{
    public const COOKIE = 'appareil_confiance';

    /** Durée de validité : un an, en minutes. */
    public const DUREE_MINUTES = 60 * 24 * 365;

    public static function marquer(User $parent): void
    {
        Cookie::queue(self::COOKIE, (string) $parent->getKey(), self::DUREE_MINUTES);
    }

    public static function parent(Request $request): ?User
    {
        $id = $request->cookie(self::COOKIE);

        if (! is_string($id) || ! ctype_digit($id)) {
            return null;
        }

        return User::find((int) $id);
    }
}
