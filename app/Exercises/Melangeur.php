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
     *
     * @return list<int>
     */
    public static function ordre(int $nombre, mixed $graine): array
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

        return $melange;
    }
}
