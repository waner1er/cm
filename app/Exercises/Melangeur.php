<?php

namespace App\Exercises;

use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;

/**
 * Ordre d'affichage mélangé mais stable : le même contenu donne toujours le même ordre
 * (pas de saut d'un rendu Livewire à l'autre) et jamais l'ordre d'origine.
 */
class Melangeur
{
    /**
     * Permutation de 0 … n-1 tirée à partir de la graine, différente de l'ordre naturel dès que n > 1.
     * Avec `$valeurs` (ex. les lettres d'un mot), l'ordre affiché diffère aussi par les valeurs :
     * deux lettres identiques échangées ne redonnent pas le mot, tant qu'il a au moins deux lettres différentes.
     *
     * @param  list<string>|null  $valeurs
     * @return list<int>
     */
    public static function ordre(int $nombre, mixed $graine, ?array $valeurs = null): array
    {
        $indices = range(0, max(0, $nombre - 1));

        if ($nombre < 2) {
            return $nombre === 1 ? [0] : [];
        }

        $hasard = new Randomizer(new Xoshiro256StarStar(hash('sha256', json_encode($graine, JSON_THROW_ON_ERROR), true)));
        $melange = $hasard->shuffleArray($indices);

        if ($melange === $indices) {
            $melange = [...array_slice($indices, 1), 0];
        }

        if ($valeurs !== null) {
            for ($decalage = 1; $decalage < $nombre && self::valeurs($melange, $valeurs) === $valeurs; $decalage++) {
                $melange = [...array_slice($melange, 1), $melange[0]];
            }
        }

        return $melange;
    }

    /**
     * @param  list<int>  $ordre
     * @param  list<string>  $valeurs
     * @return list<string>
     */
    private static function valeurs(array $ordre, array $valeurs): array
    {
        return array_map(fn (int $index): string => $valeurs[$index], $ordre);
    }
}
