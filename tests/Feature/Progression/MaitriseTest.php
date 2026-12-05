<?php

use App\Models\Attempt;
use App\Models\Child;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Progression\Palier;

/**
 * Séance en cours d'un enfant sur une notion, avec une tentative par score donné.
 *
 * @param  list<float>  $scores
 */
function seanceAvecTentatives(Child $enfant, Notion $notion, array $scores): PracticeSession
{
    $seance = PracticeSession::factory()->for($enfant)->create(['notion_id' => $notion->id]);

    foreach ($scores as $score) {
        Attempt::factory()->for($seance)->for(Exercise::factory()->for($notion))->create([
            'score' => $score,
            'correct' => $score === 1.0,
        ]);
    }

    return $seance;
}

it('enregistre la maîtrise de la notion à la fin d’une séance', function () {
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create();
    $seance = seanceAvecTentatives($enfant, $notion, [1.0, 1.0, 0.0]);

    $seance->terminer();

    $maitrise = NotionMastery::query()->sole();
    expect($maitrise->child_id)->toBe($enfant->id)
        ->and($maitrise->notion_id)->toBe($notion->id)
        ->and($maitrise->score)->toBe(18)
        ->and($maitrise->palier())->toBe(Palier::Decouverte)
        ->and($maitrise->boite_leitner)->toBe(1)
        ->and($maitrise->prochaine_revision)->toBeNull();
});

it('programme une révision à J+3 quand la notion devient acquise', function () {
    $this->travelTo('2026-12-05 10:00');
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create();
    seanceAvecTentatives($enfant, $notion, array_fill(0, 10, 1.0))->terminer();

    seanceAvecTentatives($enfant, $notion, array_fill(0, 10, 1.0))->terminer();

    $maitrise = NotionMastery::query()->sole();
    expect($maitrise->score)->toBe(100)
        ->and($maitrise->boite_leitner)->toBe(2)
        ->and($maitrise->prochaine_revision->toDateString())->toBe('2026-12-08');
});

it('ne compte qu’une fois une séance terminée deux fois', function () {
    $this->travelTo('2026-12-05 10:00');
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create();
    NotionMastery::factory()->for($enfant)->for($notion)->aReviser('2026-12-05')->create();
    $seance = seanceAvecTentatives($enfant, $notion, [1.0]);

    $seance->terminer();
    $seance->terminer();

    expect(NotionMastery::query()->sole()->boite_leitner)->toBe(3);
});

it('ne mélange pas la maîtrise de deux enfants', function () {
    $notion = Notion::factory()->create();
    seanceAvecTentatives(Child::factory()->create(), $notion, array_fill(0, 10, 1.0))->terminer();
    $enfant = Child::factory()->create();

    seanceAvecTentatives($enfant, $notion, [0.0])->terminer();

    expect(NotionMastery::query()->whereBelongsTo($enfant)->sole()->score)->toBe(0);
});

it('choisit les exercices à la difficulté du palier', function (?int $score, int $difficulte) {
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create();
    foreach ([1, 2, 3] as $niveau) {
        Exercise::factory()->for($notion)->count(PracticeSession::TAILLE)->create(['difficulte' => $niveau]);
    }
    if ($score !== null) {
        NotionMastery::factory()->for($enfant)->for($notion)->create(['score' => $score]);
    }

    $seance = PracticeSession::demarrer($enfant, $notion);

    expect(Exercise::query()->findMany($seance->exercices)->pluck('difficulte')->unique()->all())->toBe([$difficulte]);
})->with([
    'notion jamais travaillée' => [null, 1],
    'en cours' => [55, 2],
    'acquise' => [80, 3],
]);
