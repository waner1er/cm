<?php

namespace App\Exercises;

use Illuminate\Support\Str;

/**
 * Comparaison tolérante des réponses saisies : casse, espaces, nombres, accents (selon règle).
 */
class Normaliseur
{
    /**
     * @param  list<string>  $attendues  Réponses acceptées.
     */
    public static function correspond(string $saisie, array $attendues, bool $ignorerAccents = false): bool
    {
        $saisieNormalisee = self::normaliser($saisie, $ignorerAccents);

        foreach ($attendues as $attendue) {
            $attendueNormalisee = self::normaliser((string) $attendue, $ignorerAccents);

            if ($saisieNormalisee === $attendueNormalisee) {
                return true;
            }

            if (self::estNombre($saisieNormalisee) && self::estNombre($attendueNormalisee)
                && abs(self::versNombre($saisieNormalisee) - self::versNombre($attendueNormalisee)) < 1e-9) {
                return true;
            }
        }

        return false;
    }

    public static function normaliser(string $texte, bool $ignorerAccents = false): string
    {
        $texte = str_replace(["\u{2019}", "\u{00A0}", "\u{202F}"], ["'", ' ', ' '], $texte);
        $texte = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $texte) ?? ''));
        $texte = rtrim($texte, ' .!');
        $texte = preg_replace('#\s*/\s*#u', '/', $texte) ?? $texte;

        if ($ignorerAccents) {
            $texte = Str::ascii($texte);
        }

        if (self::estNombre($texte)) {
            return str_replace(' ', '', $texte);
        }

        return $texte;
    }

    /**
     * Nombre écrit à la française ou non : « 12 500 », « 3,5 », « 3.50 ».
     */
    private static function estNombre(string $texte): bool
    {
        return preg_match('/^-?\d{1,3}( ?\d{3})*([,.]\d+)?$|^-?\d+([,.]\d+)?$/', $texte) === 1;
    }

    private static function versNombre(string $texte): float
    {
        return (float) str_replace([' ', ','], ['', '.'], $texte);
    }
}
