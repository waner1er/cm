<?php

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
    $exercice = Exercise::factory()->texteATrous()->create([
        'indice' => 'Avec « nous », -ons.',
        'explication' => 'Nous allons : verbe aller.',
    ]);

    livewire(ManageExercises::class)
        ->mountAction(TestAction::make('apercu')->table($exercice))
        ->assertMountedActionModalSee(['Conjugue au présent.', 'Nous', 'allons', 'Avec « nous », -ons.', 'Nous allons : verbe aller.']);
});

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
    $exercice = Exercise::factory()->create();

    livewire(ManageExercises::class)
        ->callAction(TestAction::make(EditAction::class)->table($exercice), [
            'solution' => '{"index": 7}',
        ])
        ->assertHasFormErrors(['solution']);

    expect($exercice->refresh()->solution)->toBe(['index' => 0]);
});
