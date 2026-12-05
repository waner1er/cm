<?php

use App\Models\Attempt;
use App\Models\Child;
use App\Models\Domain;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Progression\MissionDuJour;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-12-05 10:00');
});

/**
 * Notion qui a assez d'exercices validés pour une séance entière.
 *
 * @param  array<string, mixed>  $attributs
 */
function notionEntrainable(array $attributs = []): Notion
{
    $notion = Notion::factory()->create($attributs);
    Exercise::factory()->for($notion)->count(PracticeSession::TAILLE)->create();

    return $notion;
}

function accueilEnfant(Child $enfant): mixed
{
    test()->withSession([SessionEnfant::CLE => $enfant->id]);

    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id)->test('pages::accueil');
}

it('réunit les révisions arrivées à échéance et la dernière notion pas encore acquise', function () {
    $enfant = Child::factory()->create();
    $enRetard = NotionMastery::factory()->for($enfant)->for(notionEntrainable())->aReviser('2026-12-01')->create();
    $duJour = NotionMastery::factory()->for($enfant)->for(notionEntrainable())->aReviser('2026-12-05')->create();
    NotionMastery::factory()->for($enfant)->for(notionEntrainable())->aReviser('2026-12-06')->create();
    NotionMastery::factory()->for($enfant)->for(notionEntrainable())->create(['score' => 30, 'derniere_activite' => '2026-12-01']);
    $enCours = NotionMastery::factory()->for($enfant)->for(notionEntrainable())->create(['score' => 50, 'derniere_activite' => '2026-12-04']);

    $mission = app(MissionDuJour::class)->composer($enfant);

    expect($mission['revisions']->modelKeys())->toBe([$enRetard->notion_id, $duJour->notion_id])
        ->and($mission['en_cours']->id)->toBe($enCours->notion_id);
});

it('limite la mission à trois révisions', function () {
    $enfant = Child::factory()->create();
    NotionMastery::factory()->for($enfant)->count(4)->sequence(fn () => ['notion_id' => notionEntrainable()->id])->aReviser('2026-12-05')->create();

    expect(app(MissionDuJour::class)->composer($enfant)['revisions'])->toHaveCount(MissionDuJour::REVISIONS_MAX);
});

it('ignore les notions sans exercice', function () {
    $enfant = Child::factory()->create();
    NotionMastery::factory()->for($enfant)->aReviser('2026-12-05')->create();
    NotionMastery::factory()->for($enfant)->create(['score' => 50]);

    expect(app(MissionDuJour::class)->composer($enfant))
        ->revisions->toBeEmpty()
        ->en_cours->toBeNull();
});

it('propose une nouvelle notion de la période, dans l’ordre du programme', function () {
    $enfant = Child::factory()->create();
    $premiere = Subject::factory()->create(['ordre' => 1]);
    $seconde = Subject::factory()->create(['ordre' => 2]);
    notionEntrainable(['periode' => 'P3', 'domain_id' => Domain::factory()->for($premiere)]);
    notionEntrainable(['periode' => 'P2', 'domain_id' => Domain::factory()->for($seconde)]);
    $attendue = notionEntrainable(['periode' => 'P2', 'domain_id' => Domain::factory()->for($premiere)]);
    $dejaVue = notionEntrainable(['periode' => 'P1', 'domain_id' => Domain::factory()->for($premiere)]);
    NotionMastery::factory()->for($enfant)->for($dejaVue)->create(['score' => 95]);

    expect(app(MissionDuJour::class)->composer($enfant)['en_cours']->id)->toBe($attendue->id);
});

it('ouvre une mission de 10 exercices : 2 par révision, le reste sur la notion en cours', function () {
    $enfant = Child::factory()->create();
    $revisions = NotionMastery::factory()->for($enfant)->count(2)->sequence(fn () => ['notion_id' => notionEntrainable()->id])->aReviser('2026-12-05')->create();
    $enCours = NotionMastery::factory()->for($enfant)->for(notionEntrainable())->create(['score' => 50]);

    $mission = app(MissionDuJour::class)->demarrer($enfant);

    $parNotion = Exercise::query()->findMany($mission->exercices)->countBy('notion_id');
    expect($mission)
        ->mode->toBe('mission')
        ->subject_id->toBeNull()
        ->notion_id->toBeNull()
        ->and($parNotion->all())->toEqual([
            $revisions[0]->notion_id => 2,
            $revisions[1]->notion_id => 2,
            $enCours->notion_id => 6,
        ]);
});

it('partage la mission entre les révisions quand il n’y a pas de notion en cours', function () {
    $enfant = Child::factory()->create();
    NotionMastery::factory()->for($enfant)->count(3)->sequence(fn () => ['notion_id' => notionEntrainable()->id])->aReviser('2026-12-05')->create();

    $mission = app(MissionDuJour::class)->demarrer($enfant);

    expect(Exercise::query()->findMany($mission->exercices)->countBy('notion_id')->sort()->values()->all())->toBe([3, 3, 4]);
});

it('reprend la mission déjà lancée aujourd’hui et en ouvre une nouvelle le lendemain', function () {
    $enfant = Child::factory()->create();
    notionEntrainable(['periode' => 'P1']);
    $mission = app(MissionDuJour::class)->demarrer($enfant);

    $memeJour = app(MissionDuJour::class)->demarrer($enfant);
    $this->travelTo('2026-12-06 10:00');
    $lendemain = app(MissionDuJour::class)->demarrer($enfant);

    expect($memeJour->is($mission))->toBeTrue()
        ->and($lendemain->is($mission))->toBeFalse();
});

it('met à jour chaque notion travaillée dans une mission', function () {
    $enfant = Child::factory()->create();
    $mission = PracticeSession::factory()->for($enfant)->create(['mode' => 'mission', 'subject_id' => null]);
    [$premiere, $seconde] = [Notion::factory()->create(), Notion::factory()->create()];
    Attempt::factory()->for($mission)->for(Exercise::factory()->for($premiere))->create(['score' => 1]);
    Attempt::factory()->for($mission)->for(Exercise::factory()->for($seconde))->create(['score' => 0, 'correct' => false]);

    $mission->terminer();

    expect(NotionMastery::query()->whereBelongsTo($enfant)->pluck('score', 'notion_id')->all())
        ->toEqual([$premiere->id => 10, $seconde->id => 0]);
});

it('présente la mission du jour sur l’accueil et la lance', function () {
    $enfant = Child::factory()->create();
    $notion = notionEntrainable(['titre' => 'Le futur', 'periode' => 'P1']);

    $page = accueilEnfant($enfant)
        ->assertSee('Notion du jour : Le futur')
        ->call('lancerMission');

    $page->assertRedirect(route('enfant.seance', PracticeSession::query()->where('mode', 'mission')->sole()));
});

it('annonce une mission accomplie', function () {
    $enfant = Child::factory()->create();
    notionEntrainable(['periode' => 'P1']);
    app(MissionDuJour::class)->demarrer($enfant)->terminer();

    accueilEnfant($enfant)
        ->assertSee('Mission accomplie')
        ->assertDontSee('Commencer la mission');
});

it('n’affiche pas de mission quand il n’y a rien à proposer', function () {
    accueilEnfant(Child::factory()->create())
        ->assertSee('Pas de mission aujourd’hui')
        ->assertDontSee('Commencer la mission');
});
