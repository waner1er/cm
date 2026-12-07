<?php

use App\Exercises\StatutDessin;
use App\Filament\Parent\Resources\Drawings\Pages\EditDrawing;
use App\Filament\Parent\Resources\Drawings\Pages\ListDrawings;
use App\Models\Attempt;
use App\Models\Child;
use App\Models\Drawing;
use App\Models\Exercise;
use App\Models\PracticeSession;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

/**
 * Dessin en attente d'un enfant du parent.
 */
function dessinEnvoyePar(Child $enfant): Drawing
{
    $tentative = Attempt::factory()
        ->for(PracticeSession::factory()->for($enfant))
        ->state(fn (): array => ['correct' => null, 'score' => 0, 'reponse' => []])
        ->create(['exercise_id' => Exercise::factory()->dessinLibre()]);

    return Drawing::factory()->for($tentative)->create();
}

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('parent'));

    $this->parent = User::factory()->create();
    $this->enfant = Child::factory()->for($this->parent)->create(['prenom' => 'Lise']);
    $this->actingAs($this->parent);
});

it('liste les dessins à corriger des seuls enfants du parent', function () {
    $dessin = dessinEnvoyePar($this->enfant);
    $autre = dessinEnvoyePar(Child::factory()->create());
    $corrige = dessinEnvoyePar($this->enfant);
    $corrige->update(['statut' => StatutDessin::Corrige]);

    livewire(ListDrawings::class)
        ->assertCanSeeTableRecords([$dessin])
        ->assertCanNotSeeTableRecords([$autre, $corrige])
        ->assertSee('Dessine une plante et légende ses parties.');

    $this->get(EditDrawing::getUrl(['record' => $autre]))->assertNotFound();
});

it('corrige un dessin avec la grille de critères', function () {
    $dessin = dessinEnvoyePar($this->enfant);

    livewire(EditDrawing::class, ['record' => $dessin->id])
        ->assertSee('Lise')
        ->assertSee('Les parties sont légendées.')
        ->fillForm(['criteres' => [0, 1], 'note_parent' => 2, 'commentaire_parent' => 'Bravo, c’est complet !'])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified()
        ->assertRedirect(ListDrawings::getUrl());

    expect($dessin->fresh())
        ->statut->toBe(StatutDessin::Corrige)
        ->note_parent->toBe(2)
        ->commentaire_parent->toBe('Bravo, c’est complet !')
        ->and($dessin->attempt->fresh())->score->toBe(1.0)->correct->toBeTrue();
});
