<?php

use App\Models\Attempt;
use App\Models\Child;
use App\Models\Domain;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Livewire\Livewire;

function pageEnfant(Child $enfant, string $page, array $parametres = []): mixed
{
    test()->withSession([SessionEnfant::CLE => $enfant->id]);

    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id)->test($page, $parametres);
}

/**
 * Séance terminée d'un enfant sur une notion, avec des tentatives créées au moment indiqué.
 *
 * @param  list<float>  $scores
 */
function seanceTerminee(Child $enfant, Notion $notion, array $scores, string $date): PracticeSession
{
    test()->travelTo($date);
    $seance = PracticeSession::factory()->for($enfant)->create(['notion_id' => $notion->id, 'subject_id' => $notion->domain->subject_id]);
    foreach ($scores as $score) {
        Attempt::factory()->for($seance)->for(Exercise::factory()->for($notion))->create(['score' => $score, 'correct' => $score === 1.0]);
    }
    $seance->terminer();

    return $seance;
}

it('affiche le pourcentage de chaque matière et le palier de ses notions', function () {
    $enfant = Child::factory()->create();
    $matiere = Subject::factory()->create(['nom' => 'Mathématiques']);
    $domaine = Domain::factory()->for($matiere)->create();
    $acquise = Notion::factory()->for($domaine)->create(['titre' => 'Les fractions']);
    Notion::factory()->for($domaine)->create(['titre' => 'Les angles']);
    NotionMastery::factory()->for($enfant)->for($acquise)->create(['score' => 80]);

    pageEnfant($enfant, 'pages::progression')
        ->assertSee('Mathématiques')
        ->assertSee('40 %')
        ->assertSeeHtml('title="Acquis"')
        ->assertSeeHtml('title="Pas encore travaillée"');
});

it('montre les séances de la semaine et les notions qui ont progressé', function () {
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create(['titre' => 'Le passé composé']);
    $ancienne = Notion::factory()->create(['titre' => 'Les homophones']);
    seanceTerminee($enfant, $ancienne, array_fill(0, 10, 1.0), '2026-11-20 10:00');
    seanceTerminee($enfant, $notion, array_fill(0, 10, 1.0), '2026-12-04 10:00');

    $this->travelTo('2026-12-05 10:00');

    $page = pageEnfant($enfant, 'pages::progression');

    $page->assertSee('expédition cette semaine')
        ->assertSee('vendredi 4 décembre')
        ->assertSee('Ça progresse');
    expect($page->instance()->notionsQuiOntProgresse->pluck('notion.titre')->all())->toBe(['Le passé composé']);
});

it('n’annonce pas de progrès quand le palier n’a pas changé', function () {
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create(['titre' => 'Le passé composé']);
    seanceTerminee($enfant, $notion, array_fill(0, 10, 0.0), '2026-12-04 10:00');

    $this->travelTo('2026-12-05 10:00');

    pageEnfant($enfant, 'pages::progression')
        ->assertSee('expédition cette semaine')
        ->assertDontSee('Ça progresse');
});

it('affiche le palier des notions travaillées sur la page de la matière', function () {
    $enfant = Child::factory()->create();
    $notion = Notion::factory()->create();
    NotionMastery::factory()->for($enfant)->for($notion)->create(['score' => 95]);

    pageEnfant($enfant, 'pages::matiere', ['subject' => $notion->domain->subject])
        ->assertSee('Maîtrisé');
});

it('dresse le bilan d’une mission avec le palier de chaque notion', function () {
    $enfant = Child::factory()->create();
    $mission = PracticeSession::factory()->for($enfant)->create(['mode' => 'mission', 'subject_id' => null]);
    $notion = Notion::factory()->create(['titre' => 'Les déterminants']);
    Attempt::factory()->for($mission)->count(9)->sequence(fn () => ['exercise_id' => Exercise::factory()->for($notion)->create()->id])->create();
    $mission->terminer();

    pageEnfant($enfant, 'pages::bilan', ['practiceSession' => $mission])
        ->assertSee('Expédition du jour')
        ->assertSee('Îles travaillées')
        ->assertSee('Les déterminants')
        ->assertSee('En cours')
        ->assertSee('Ça progresse !')
        ->assertSee('Retour à l’accueil')
        ->assertDontSee('Rejouer');
});
