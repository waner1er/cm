<?php

namespace App\Progression;

use Carbon\CarbonImmutable;

/**
 * Révisions espacées par notion (§8.2 du plan), en 5 boîtes.
 *
 * Boîte 1 : notion en apprentissage, sans révision prévue. Une séance réussie sur une notion acquise
 * la fait monter d'une boîte ; la boîte fixe le délai avant la prochaine révision (J+3, J+7, J+15, J+30).
 * Une séance ratée la fait redescendre d'une boîte. Réussir une notion avant sa date de révision ne la fait pas monter.
 */
class LeitnerScheduler
{
    public const BOITE_MAX = 5;

    /**
     * Jours avant la prochaine révision, par boîte.
     *
     * @var array<int, int>
     */
    public const INTERVALLES = [2 => 3, 3 => 7, 4 => 15, 5 => 30];

    /**
     * Score minimal (0 à 1) des exercices de la notion dans la séance pour qu'elle compte comme réussie.
     */
    public const SEUIL_REUSSITE = 0.8;

    /**
     * @return array{boite: int, prochaine_revision: ?CarbonImmutable}
     */
    public function planifier(int $boite, ?CarbonImmutable $prochaineRevision, float $scoreSeance, Palier $palier, CarbonImmutable $aujourdhui): array
    {
        $aujourdhui = $aujourdhui->startOfDay();
        $reussie = $scoreSeance >= self::SEUIL_REUSSITE;

        if ($reussie && $boite > 1 && $prochaineRevision !== null && $prochaineRevision->startOfDay()->gt($aujourdhui)) {
            return ['boite' => $boite, 'prochaine_revision' => $prochaineRevision];
        }

        $boite = match (true) {
            ! $reussie => max(1, $boite - 1),
            $boite === 1 && ! $palier->estAcquis() => 1,
            default => min(self::BOITE_MAX, $boite + 1),
        };

        return [
            'boite' => $boite,
            'prochaine_revision' => $boite > 1 ? $aujourdhui->addDays(self::INTERVALLES[$boite]) : null,
        ];
    }
}
