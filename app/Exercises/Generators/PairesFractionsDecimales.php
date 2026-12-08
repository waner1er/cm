<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Memory fraction décimale ↔ nombre à virgule (type `paires`) : « 37/100 » ↔ « 0,37 ».
 *
 * 1 : 4 paires de dixièmes — 2 : 5 paires, dixièmes et centièmes — 3 : 6 paires, plus grands que 1.
 */
class PairesFractionsDecimales implements Generateur
{
    use FabriqueJeux;

    public function notion(): string
    {
        return 'maths-ecriture-a-virgule';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        // En centièmes.
        $valeurs = self::differents(3 + $difficulte, fn (): int => match ($difficulte) {
            1 => $hasard->getInt(1, 9) * 10,
            2 => $hasard->getInt(0, 1) === 1 ? $hasard->getInt(1, 9) * 10 : $hasard->getInt(1, 99),
            default => $hasard->getInt(101, 499),
        });

        $paires = array_map(fn (int $valeur): array => [
            $valeur % 10 === 0 && $difficulte < 3 ? ($valeur / 10).'/10' : "{$valeur}/100",
            Nombre::ecrire($valeur, 2),
        ], $valeurs);

        return self::memory($difficulte, 'Retrouve chaque fraction décimale et son écriture à virgule.', $paires);
    }
}
