<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Colorier une fraction d'un disque, d'une barre ou d'une tablette (type `tablette`).
 *
 * 1 : demis, tiers, quarts — 2 : jusqu'aux dixièmes — 3 : fraction à colorier sur une tablette d'un autre partage (2/3 de 12 carreaux).
 */
class TabletteFractions implements Generateur
{
    public function notion(): string
    {
        return 'maths-fractions-lire-ecrire';
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        if ($difficulte === 3) {
            return $this->tablette($difficulte, $hasard);
        }

        $denominateur = $difficulte === 1 ? $hasard->getInt(2, 4) : $hasard->getInt(5, 10);
        $numerateur = $hasard->getInt(1, $denominateur - 1);
        $forme = $hasard->getInt(0, 1) === 0 ? 'disque' : 'barre';

        return new ExerciceGenere(
            'tablette',
            $difficulte,
            ['consigne' => "Colorie {$numerateur}/{$denominateur} ".($forme === 'disque' ? 'du disque' : 'de la barre').'.', 'forme' => $forme, 'parts' => $denominateur],
            ['numerateur' => $numerateur, 'denominateur' => $denominateur],
            "La figure est partagée en {$denominateur} parts égales : on en colorie {$numerateur}.",
            'Le nombre du bas dit en combien de parts on partage ; celui du haut, combien on en prend.',
        );
    }

    protected function tablette(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$lignes, $colonnes] = [[2, 6], [3, 4], [4, 6], [3, 8], [4, 5], [2, 5]][$hasard->getInt(0, 5)];
        $total = $lignes * $colonnes;
        $diviseurs = array_values(array_filter(range(2, $total - 1), fn (int $d): bool => $total % $d === 0));
        $denominateur = $diviseurs[$hasard->getInt(0, count($diviseurs) - 1)];
        $numerateur = $hasard->getInt(1, $denominateur - 1);
        $parts = intdiv($total, $denominateur) * $numerateur;

        return new ExerciceGenere(
            'tablette',
            $difficulte,
            ['consigne' => "La tablette de chocolat a {$total} carreaux. Colorie les {$numerateur}/{$denominateur} de la tablette.", 'forme' => 'rectangle', 'lignes' => $lignes, 'colonnes' => $colonnes],
            ['numerateur' => $numerateur, 'denominateur' => $denominateur],
            "{$total} : {$denominateur} = ".intdiv($total, $denominateur)." carreaux pour 1/{$denominateur}, donc {$parts} carreaux pour {$numerateur}/{$denominateur}.",
            "Cherche d’abord combien de carreaux fait 1/{$denominateur} de la tablette.",
        );
    }
}
