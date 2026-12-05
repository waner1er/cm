<?php

namespace App\Exercises\Generators;

/**
 * Écriture française des nombres : espace fine insécable entre les classes, virgule décimale.
 * Les décimaux sont manipulés en entiers (centièmes, millièmes…) pour que les calculs restent exacts.
 */
final class Nombre
{
    public const SEPARATEUR = "\u{202F}";

    /**
     * `ecrire(12345)` → « 12 345 » ; `ecrire(1250, 2)` → « 12,5 » ; `ecrire(1250, 2, true)` → « 12,50 ».
     *
     * @param  int  $valeur  Nombre exprimé en unités de 10^-$decimales.
     */
    public static function ecrire(int $valeur, int $decimales = 0, bool $zerosFinaux = false): string
    {
        $signe = $valeur < 0 ? '-' : '';
        $valeur = abs($valeur);
        $diviseur = 10 ** $decimales;

        $entiere = number_format(intdiv($valeur, $diviseur), 0, ',', self::SEPARATEUR);

        if ($decimales === 0) {
            return $signe.$entiere;
        }

        $fraction = str_pad((string) ($valeur % $diviseur), $decimales, '0', STR_PAD_LEFT);

        if (! $zerosFinaux) {
            $fraction = rtrim($fraction, '0');
        }

        return $signe.$entiere.($fraction === '' ? '' : ','.$fraction);
    }
}
