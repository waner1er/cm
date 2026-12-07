<?php

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Filament\Resources\Exercises\Pages\ManageExercises;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->admin()->create());
});

it('montre l’aperçu d’un exercice tel que l’enfant le voit, avec la bonne réponse', function () {
    $exercice = Exercise::factory()->texteATrous()->brouillon()->create([
        'indice' => 'Avec « nous », -ons.',
        'explication' => 'Nous allons : verbe aller.',
    ]);

    livewire(ManageExercises::class)
        ->mountAction(TestAction::make('apercu')->table($exercice))
        ->assertMountedActionModalSee(['Conjugue au présent.', 'Nous', 'allons', 'Avec « nous », -ons.', 'Nous allons : verbe aller.']);
});

it('montre l’aperçu des types interactifs avec la solution en place', function (string $etat, array $attendus) {
    $exercice = Exercise::factory()->{$etat}()->brouillon()->create();

    livewire(ManageExercises::class)
        ->mountAction(TestAction::make('apercu')->table($exercice))
        ->assertMountedActionModalSee($attendus);
})->with([
    'classement par catégories' => ['classement', ['Range chaque mot selon sa nature.', 'Noms', 'Verbes', 'courir']],
    'classement dans l’ordre' => ['classementOrdre', ['le plus petit', '1 099', '9 011']],
    'appariement' => ['appariement', ['Relie chaque mot anglais', 'dog', 'chien']],
    'droite graduée' => ['droiteGraduee', ['Place le nombre 3/4', 'fill-juste']],
    'frise chronologique' => ['frise', ['Place 1492 sur la frise.', 'Moyen Âge', 'Temps modernes']],
    'opération posée' => ['calculPose', ['Pose et calcule.', 'case inline-flex']],
    'tableau de conjugaison' => ['conjugaisonTableau', ['être', 'sommes']],
    'écoute (texte révélé)' => ['ecoute', ['Quelle couleur as-tu entendue ?', 'Texte entendu', 'Blue']],
    'lecture' => ['lectureComprehension', ['Le renard entra sans bruit', 'Qui entre ?', 'le poulailler']],
    'géométrie (exemple de solution)' => ['geometrieGuidee', ['Trace un carré de 3 carreaux de côté.', 'Quadrillage de 8 carreaux sur 6']],
    'carte à zones (étiquettes à leur place)' => ['carteZones', ['Place les continents sur la carte.', 'Afrique', 'Asie', 'Bonne réponse']],
]);

it('crée un exercice dont le contenu respecte le schéma de son type', function () {
    $notion = Notion::factory()->create();

    livewire(ManageExercises::class)
        ->callAction(CreateAction::class, [
            'notion_id' => $notion->id,
            'type' => 'qcm',
            'difficulte' => 2,
            'statut' => 'valide',
            'payload' => '{"question": "Combien font 2 × 3 ?", "choix": ["5", "6"]}',
            'solution' => '{"index": 1}',
        ])
        ->assertHasNoFormErrors();

    expect(Exercise::sole())
        ->payload->toBe(['question' => 'Combien font 2 × 3 ?', 'choix' => ['5', '6']])
        ->solution->toBe(['index' => 1])
        ->statut->toBe(StatutExercice::Valide);
});

it('refuse une solution incohérente avec le contenu', function () {
    $exercice = Exercise::factory()->brouillon()->create();

    livewire(ManageExercises::class)
        ->callAction(TestAction::make(EditAction::class)->table($exercice), [
            'solution' => '{"index": 7}',
        ])
        ->assertHasFormErrors(['solution']);

    expect($exercice->refresh()->solution)->toBe(['index' => 0]);
});

it('ouvre la file de relecture sur les brouillons', function () {
    $brouillon = Exercise::factory()->brouillon()->create();
    $valide = Exercise::factory()->create();

    livewire(ManageExercises::class)
        ->assertCanSeeTableRecords([$brouillon])
        ->assertCanNotSeeTableRecords([$valide]);
});

it('n’affiche pas les exercices des générateurs, qui ne se relisent pas', function () {
    $redige = Exercise::factory()->create();
    $genere = Exercise::factory()->create(['source' => SourceExercice::Generateur]);

    livewire(ManageExercises::class)
        ->filterTable('statut', StatutExercice::Valide->value)
        ->assertCanSeeTableRecords([$redige])
        ->assertCanNotSeeTableRecords([$genere]);
});

it('valide un brouillon relu', function () {
    $exercice = Exercise::factory()->brouillon()->create();

    livewire(ManageExercises::class)
        ->callAction(TestAction::make('valider')->table($exercice))
        ->assertNotified('Exercice validé');

    expect($exercice->refresh()->statut)->toBe(StatutExercice::Valide);
});

it('rejette un exercice avec un motif obligatoire', function () {
    $exercice = Exercise::factory()->brouillon()->create();

    livewire(ManageExercises::class)
        ->callAction(TestAction::make('rejeter')->table($exercice), ['motif_rejet' => ''])
        ->assertHasFormErrors(['motif_rejet' => 'required']);

    expect($exercice->refresh()->statut)->toBe(StatutExercice::Brouillon);

    livewire(ManageExercises::class)
        ->callAction(TestAction::make('rejeter')->table($exercice), ['motif_rejet' => 'Deux bonnes réponses possibles'])
        ->assertHasNoFormErrors();

    expect($exercice->refresh())
        ->statut->toBe(StatutExercice::Rejete)
        ->motif_rejet->toBe('Deux bonnes réponses possibles');
});

it('valide plusieurs brouillons d’un coup', function () {
    $brouillons = Exercise::factory()->brouillon()->count(2)->create();

    livewire(ManageExercises::class)
        ->selectTableRecords($brouillons)
        ->callAction(TestAction::make('valider')->table()->bulk());

    expect(Exercise::query()->valides()->count())->toBe(2);
});
