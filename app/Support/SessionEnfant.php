<?php

namespace App\Support;

use App\Models\Child;
use Illuminate\Http\Request;

/**
 * Session de l'enfant connecté par PIN, indépendante de l'auth parent.
 */
class SessionEnfant
{
    public const CLE = 'enfant_id';

    public static function connecter(Child $enfant): void
    {
        session()->regenerate();
        session()->put(self::CLE, $enfant->getKey());
    }

    public static function deconnecter(): void
    {
        session()->forget(self::CLE);
        session()->regenerateToken();
    }

    /**
     * L'enfant connecté, seulement s'il appartient au parent de cet appareil.
     */
    public static function enfant(Request $request): ?Child
    {
        $id = session(self::CLE);
        $parent = AppareilDeConfiance::parent($request);

        if ($id === null || $parent === null) {
            return null;
        }

        return $parent->children()->find($id);
    }
}
