<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Divisions euclidiennes par un nombre à un chiffre : quotient et reste à compléter.
 *
 * 1 : deux chiffres par 2 à 5 — 2 : trois chiffres par 2 à 9 — 3 : quatre chiffres par 3 à 9.
 */
class DivisionEuclidienne extends GenerateurCalcul
{
    public static function notion(): string
    {
        return 'maths-division-euclidienne';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$dividende, $diviseur] = match ($difficulte) {
            1 => [$hasard->getInt(11, 99), $hasard->getInt(2, 5)],
            2 => [$hasard->getInt(100, 999), $hasard->getInt(2, 9)],
            default => [$hasard->getInt(1000, 9999), $hasard->getInt(3, 9)],
        };

        $quotient = intdiv($dividende, $diviseur);
        $reste = $dividende % $diviseur;
        $nombre = $this->n($dividende);
        $multiple = $this->n($diviseur * $quotient);

        return $this->texteATrous(
            $difficulte,
            "Pose et effectue la division de {$nombre} par {$diviseur}.",
            'Quotient : ___ Reste : ___',
            [$this->n($quotient), (string) $reste],
            $reste === 0
                ? "{$diviseur} × ".$this->n($quotient)." = {$nombre} : la division tombe juste, le reste est 0."
                : "{$diviseur} × ".$this->n($quotient)." = {$multiple}, et {$nombre} − {$multiple} = {$reste}, qui est plus petit que {$diviseur}. "
                    ."Donc {$nombre} = ({$diviseur} × ".$this->n($quotient).") + {$reste}.",
            "Le reste doit être plus petit que {$diviseur}. Vérifie : ({$diviseur} × quotient) + reste = {$nombre}.",
        );
    }
}
