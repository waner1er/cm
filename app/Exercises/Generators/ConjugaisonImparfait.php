<?php

namespace App\Exercises\Generators;

/**
 * Imparfait : 1 — 1er groupe, être, avoir ; 2 — 2e groupe, être, avoir ; 3 — les huit irréguliers du programme.
 */
class ConjugaisonImparfait extends GenerateurConjugaison
{
    public static function notion(): string
    {
        return 'fr-imparfait';
    }

    protected function tirage(int $difficulte): array
    {
        return ['verbes' => match ($difficulte) {
            1 => [...self::PREMIER_GROUPE, ...self::PREMIER_GROUPE_ETRE, ...self::ETRE_AVOIR],
            2 => [...self::DEUXIEME_GROUPE, ...self::ETRE_AVOIR],
            default => [...self::IRREGULIERS, ...self::ETRE_AVOIR],
        }, 'temps' => ['imparfait']];
    }
}
