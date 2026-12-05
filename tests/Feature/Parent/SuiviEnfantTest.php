<?php

use App\Filament\Parent\Resources\Children\Pages\ViewChild;
use App\Filament\Parent\Resources\Children\RelationManagers\AttemptsRelationManager;
use App\Filament\Parent\Resources\Children\RelationManagers\NotionMasteriesRelationManager;
use App\Filament\Parent\Widgets\ActiviteEnfants;
use App\Models\Attempt;
use App\Models\Child;
use App\Models\Domain;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('parent'));
    $this->travelTo('2026-12-05 18:00');
});

/**
 * Séance d'un enfant sur une notion : une réponse par score, chacune d'une durée de 30 s.
 *
 * @param  list<float>  $scores
 */
function seanceDuParent(Child $enfant, Notion $notion, array $scores, string $debut = '2026-12-04 17:00'): PracticeSession
{
    $seance = PracticeSession::factory()->for($enfant)->create(['notion_id' => $notion->id, 'debut' => $debut]);

    foreach ($scores as $score) {
        Attempt::factory()->for($seance)->for(Exercise::factory()->for($notion))->create([
            'score' => $score,
            'correct' => $score === 1.0,
            'duree_ms' => 30_000,
            'created_at' => $debut,
        ]);
    }

    return $seance;
}

it('résume l’activité de la semaine de chaque enfant sur le tableau de bord', function () {
    $parent = User::factory()->create();
    $enfant = Child::factory()->for($parent)->create(['prenom' => 'Camille']);
    $autre = Child::factory()->create(['prenom' => 'Dominique']);
    $notion = Notion::factory()->for(Domain::factory()->for(Subject::factory()->create(['nom' => 'Mathématiques'])))->create();
    seanceDuParent($enfant, $notion, array_fill(0, 10, 1.0));
    seanceDuParent($enfant, $notion, array_fill(0, 10, 1.0));
    seanceDuParent($enfant, $notion, array_fill(0, 10, 1.0), '2026-11-20 17:00');

    $this->actingAs($parent);

    livewire(ActiviteEnfants::class)
        ->assertCanSeeTableRecords([$enfant])
        ->assertCanNotSeeTableRecords([$autre])
        ->assertTableColumnStateSet('temps', '10 min', $enfant)
        ->assertTableColumnStateSet('seances', 2, $enfant)
        ->assertTableColumnStateSet('matieres', ['Mathématiques'], $enfant);
});

it('signale les notions où l’enfant réussit mal', function (array $scores, ?array $attendu) {
    $parent = User::factory()->create();
    $enfant = Child::factory()->for($parent)->create();
    $notion = Notion::factory()->create(['titre' => 'Les fractions']);
    seanceDuParent($enfant, $notion, $scores);

    $this->actingAs($parent);

    livewire(ActiviteEnfants::class)->assertTableColumnStateSet('difficultes', $attendu, $enfant);
})->with([
    'moins de 60 % sur 5 réponses' => [[1.0, 1.0, 0.0, 0.5, 0.0], ['Les fractions (50 % de réussite)']],
    'trop peu de réponses pour juger' => [[0.0, 0.0, 0.0, 0.0], null],
    '60 % de réussite' => [[1.0, 1.0, 1.0, 0.0, 0.0], null],
]);

it('ouvre la fiche de son enfant et pas celle d’un autre parent', function () {
    $parent = User::factory()->create();
    $enfant = Child::factory()->for($parent)->create();
    $autre = Child::factory()->create();

    $this->actingAs($parent);

    $this->get(route('filament.parent.resources.children.view', $enfant))->assertOk();
    $this->get(route('filament.parent.resources.children.view', $autre))->assertNotFound();
});

it('affiche la maîtrise de l’enfant par matière sur sa fiche', function () {
    $parent = User::factory()->create();
    $enfant = Child::factory()->for($parent)->create();
    $matiere = Subject::factory()->create(['nom' => 'Français']);
    $domaine = Domain::factory()->for($matiere)->create();
    NotionMastery::factory()->for($enfant)->for(Notion::factory()->for($domaine))->create(['score' => 90]);
    Notion::factory()->for($domaine)->create();

    $this->actingAs($parent);

    livewire(ViewChild::class, ['record' => $enfant->getRouteKey()])
        ->assertSchemaStateSet(["matiere_{$matiere->id}" => '45 %'], 'infolist');
});

it('liste la maîtrise par notion de l’enfant, filtrable par palier', function () {
    $parent = User::factory()->create();
    $enfant = Child::factory()->for($parent)->create();
    $acquise = NotionMastery::factory()->for($enfant)->create(['score' => 75]);
    $enCours = NotionMastery::factory()->for($enfant)->create(['score' => 45]);
    $frere = NotionMastery::factory()->for(Child::factory()->for($parent))->create(['score' => 75]);

    $this->actingAs($parent);

    livewire(NotionMasteriesRelationManager::class, ['ownerRecord' => $enfant, 'pageClass' => ViewChild::class])
        ->assertCanSeeTableRecords([$acquise, $enCours])
        ->assertCanNotSeeTableRecords([$frere])
        ->assertTableColumnStateSet('palier', 'Acquis', $acquise)
        ->filterTable('palier', 'acquis')
        ->assertCanSeeTableRecords([$acquise])
        ->assertCanNotSeeTableRecords([$enCours]);
});

it('montre l’historique des réponses de l’enfant en clair', function () {
    $parent = User::factory()->create();
    $enfant = Child::factory()->for($parent)->create();
    $seance = PracticeSession::factory()->for($enfant)->create();
    $qcm = Attempt::factory()->for($seance)->for(Exercise::factory()->state([
        'payload' => ['question' => 'Combien font 6 × 7 ?', 'choix' => ['42', '48']],
        'solution' => ['index' => 1],
    ]))->create(['reponse' => ['index' => 1], 'score' => 0, 'correct' => false]);
    $saisie = Attempt::factory()->for($seance)->for(Exercise::factory()->saisieCourte('300'))->create(['reponse' => ['texte' => '300']]);
    $autre = Attempt::factory()->create();

    $this->actingAs($parent);

    livewire(AttemptsRelationManager::class, ['ownerRecord' => $enfant, 'pageClass' => ViewChild::class])
        ->assertCanSeeTableRecords([$qcm, $saisie])
        ->assertCanNotSeeTableRecords([$autre])
        ->assertTableColumnStateSet('reponse', '48', $qcm)
        ->assertTableColumnStateSet('reponse', '300', $saisie)
        ->filterTable('erreurs')
        ->assertCanSeeTableRecords([$qcm])
        ->assertCanNotSeeTableRecords([$saisie]);
});
