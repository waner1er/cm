<?php

namespace App\Exercises\Generators;

/**
 * Passé composé : 1 — 1er groupe avec avoir, être, avoir ; 2 — 2e groupe et verbes conjugués avec être ;
 * 3 — les huit irréguliers du programme (dont aller et venir, avec être).
 */
class ConjugaisonPasseCompose extends GenerateurConjugaison
{
    public static function notion(): string
    {
        return 'fr-passe-compose';
    }

    protected function tirage(int $difficulte): array
    {
        return ['verbes' => match ($difficulte) {
            1 => [...self::PREMIER_GROUPE, ...self::ETRE_AVOIR],
            2 => [...self::DEUXIEME_GROUPE, ...self::PREMIER_GROUPE_ETRE],
            default => self::IRREGULIERS,
        }, 'temps' => ['passe_compose']];
    }
}
