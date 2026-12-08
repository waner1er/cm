<?php

namespace App\Exercises\Generators;

use App\Exercises\Types\Horloge;
use Random\Randomizer;

/**
 * Horloge à aiguilles (type `horloge`) : lire l'heure, placer les aiguilles, calculer une heure d'arrivée.
 *
 * 1 : heures et quarts — 2 : minutes de 5 en 5, durées courtes — 3 : minute près, durées jusqu'à 3 h.
 */
class HorlogeAiguilles implements Generateur
{
    private const TRAJETS = ['Le train', 'Le bus', 'Le bateau', 'La navette', 'Le car scolaire'];

    public function notion(): string
    {
        return 'maths-heures-durees';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $pas = $difficulte === 3 ? 1 : 5;
        $minutes = $hasard->getInt(1, 12) * 60 + match ($difficulte) {
            1 => 15 * $hasard->getInt(0, 3),
            2 => 5 * $hasard->getInt(0, 11),
            default => $hasard->getInt(0, 59),
        };
        $heure = Horloge::format($minutes);
        $mode = $difficulte === 1 ? ['lire', 'regler'][$hasard->getInt(0, 1)] : ['lire', 'regler', 'calculer'][$hasard->getInt(0, 2)];

        if ($mode === 'calculer') {
            $minutes = $hasard->getInt(6, 18) * 60 + 5 * $hasard->getInt(0, 11);
            $heure = Horloge::format($minutes);
            $duree = 5 * ($difficulte === 2 ? $hasard->getInt(2, 18) : $hasard->getInt(12, 36));
            $arrivee = Horloge::format($minutes + $duree);
            $trajet = self::TRAJETS[$hasard->getInt(0, count(self::TRAJETS) - 1)];

            return new ExerciceGenere(
                'horloge',
                $difficulte,
                ['consigne' => "{$trajet} part à l’heure indiquée par l’horloge. Le trajet dure ".self::duree($duree).'. Affiche l’heure d’arrivée.', 'mode' => 'calculer', 'heure' => $heure, 'duree' => $duree, 'pas' => 5],
                ['heure' => $arrivee],
                'Départ à '.Horloge::ecrire($heure).', + '.self::duree($duree).' = '.Horloge::ecrire($arrivee).'.',
                'Ajoute d’abord les heures, puis les minutes. 60 minutes font une heure.',
            );
        }

        return new ExerciceGenere(
            'horloge',
            $difficulte,
            $mode === 'lire'
                ? ['consigne' => 'Quelle heure indique l’horloge ? Affiche-la en chiffres.', 'mode' => 'lire', 'heure' => $heure, 'pas' => $pas]
                : ['consigne' => 'Place les aiguilles sur '.Horloge::ecrire($heure).'.', 'mode' => 'regler', 'pas' => $pas],
            ['heure' => $heure],
            'La petite aiguille montre les heures, la grande les minutes : '.Horloge::ecrire($heure).'.',
            'Quand la grande aiguille est sur le 3, il est « et quart » : 15 minutes.',
        );
    }

    private static function duree(int $minutes): string
    {
        $heures = intdiv($minutes, 60);
        $reste = $minutes % 60;

        return trim(($heures > 0 ? "{$heures} h " : '').($reste > 0 ? "{$reste} min" : ''));
    }
}
