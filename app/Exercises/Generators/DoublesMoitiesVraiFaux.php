<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Doubles et moitiés en vrai ou faux : « 72 est le double de 36. » Une fois sur deux, l'affirmation est fausse
 * (erreur de dizaine, d'unité, ou double et moitié confondus).
 *
 * 1 : jusqu'à 50 — 2 : jusqu'à 500 — 3 : moitiés de nombres impairs (décimaux).
 */
class DoublesMoitiesVraiFaux extends GenerateurCalcul
{
    public function notion(): string
    {
        return 'maths-calcul-mental-numeration';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $n = match ($difficulte) {
            1 => $hasard->getInt(6, 50),
            2 => $hasard->getInt(26, 250),
            default => 2 * $hasard->getInt(3, 49) + 1,
        };
        $vraie = $this->pileOuFace($hasard);
        $double = $this->pileOuFace($hasard) && $difficulte < 3;

        if (! $double && $difficulte < 3) {
            $n += $n % 2;
        }

        // Valeurs en dixièmes : la moitié d'un impair tombe sur ,5.
        $juste = $double ? 20 * $n : 5 * $n;
        $erreur = $this->choisir($hasard, [100, -100, 10, -10]);
        $propose = $vraie ? $juste : ($juste + $erreur > 0 ? $juste + $erreur : $juste - $erreur);
        $vraie = $propose === $juste;

        $texte = fn (int $dixiemes): string => $dixiemes % 10 === 0 ? $this->n(intdiv($dixiemes, 10)) : $this->n($dixiemes, 1);
        $valeur = $texte($propose);
        $nombre = $this->n($n);

        $affirmation = $double ? "{$valeur} est le double de {$nombre}." : "{$valeur} est la moitié de {$nombre}.";
        $explication = $double
            ? "Le double de {$nombre}, c'est {$nombre} + {$nombre} = {$texte($juste)}."
            : "La moitié de {$nombre}, c'est {$texte($juste)}, car {$texte($juste)} + {$texte($juste)} = {$nombre}.";

        return $this->vraiFaux(
            $difficulte,
            $affirmation,
            $vraie,
            $explication,
            $double ? 'Double les dizaines, puis les unités.' : 'Partage les dizaines en deux, puis les unités.',
        );
    }
}
