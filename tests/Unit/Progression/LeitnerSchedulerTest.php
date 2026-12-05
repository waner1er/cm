<?php

use App\Progression\LeitnerScheduler;
use App\Progression\Palier;
use Carbon\CarbonImmutable;

it('planifie la prochaine révision après une séance', function (int $boite, ?string $prevue, float $score, Palier $palier, int $boiteAttendue, ?string $revisionAttendue) {
    $planning = (new LeitnerScheduler)->planifier(
        $boite,
        $prevue === null ? null : CarbonImmutable::parse($prevue),
        $score,
        $palier,
        CarbonImmutable::parse('2026-12-05 17:30'),
    );

    expect($planning['boite'])->toBe($boiteAttendue)
        ->and($planning['prochaine_revision']?->toDateString())->toBe($revisionAttendue);
})->with([
    'notion pas encore acquise : pas de révision' => [1, null, 1.0, Palier::EnCours, 1, null],
    'notion acquise : révision à J+3' => [1, null, 0.9, Palier::Acquis, 2, '2026-12-08'],
    'révision réussie : J+7' => [2, '2026-12-05', 0.8, Palier::Acquis, 3, '2026-12-12'],
    'révision en retard réussie : J+15' => [3, '2026-11-20', 1.0, Palier::Maitrise, 4, '2026-12-20'],
    'boîte 4 réussie : J+30' => [4, '2026-12-05', 1.0, Palier::Maitrise, 5, '2027-01-04'],
    'dernière boîte : reste à J+30' => [5, '2026-12-05', 1.0, Palier::Maitrise, 5, '2027-01-04'],
    'révision ratée : redescend d’une boîte' => [3, '2026-12-05', 0.7, Palier::Acquis, 2, '2026-12-08'],
    'erreur en boîte 2 : retour en apprentissage' => [2, '2026-12-05', 0.5, Palier::Acquis, 1, null],
    'erreur en boîte 1 : y reste' => [1, null, 0.2, Palier::Decouverte, 1, null],
    'réussie avant la date : rien ne change' => [3, '2026-12-09', 1.0, Palier::Maitrise, 3, '2026-12-09'],
    'ratée avant la date : redescend quand même' => [3, '2026-12-09', 0.5, Palier::Acquis, 2, '2026-12-08'],
]);
