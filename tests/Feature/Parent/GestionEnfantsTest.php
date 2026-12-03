<?php

use App\Filament\Parent\Resources\Children\Pages\ManageChildren;
use App\Models\Child;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('parent'));
    $this->parent = User::factory()->create();
    $this->actingAs($this->parent);
});

it('liste uniquement les enfants du parent connecté', function () {
    $miens = Child::factory()->for($this->parent)->count(2)->create();
    $autres = Child::factory()->count(2)->create();

    livewire(ManageChildren::class)
        ->assertCanSeeTableRecords($miens)
        ->assertCanNotSeeTableRecords($autres);
});

it('crée un profil enfant avec un PIN hashé', function () {
    livewire(ManageChildren::class)
        ->callAction(CreateAction::class, [
            'prenom' => 'Camille',
            'avatar' => 'vert',
            'pin_hash' => '2580',
            'niveau' => 'CM1',
        ])
        ->assertHasNoFormErrors();

    $enfant = Child::sole();

    expect($enfant->user_id)->toBe($this->parent->id)
        ->and($enfant->pin_hash)->not->toBe('2580')
        ->and($enfant->verifierPin('2580'))->toBeTrue();
});

it('exige un PIN de 4 chiffres', function (string $pin) {
    livewire(ManageChildren::class)
        ->callAction(CreateAction::class, [
            'prenom' => 'Camille',
            'avatar' => 'vert',
            'pin_hash' => $pin,
            'niveau' => 'CM1',
        ])
        ->assertHasFormErrors(['pin_hash']);

    expect(Child::count())->toBe(0);
})->with(['', '123', '12345', '12a4']);

it('garde le PIN actuel si le champ est laissé vide à l’édition', function () {
    $enfant = Child::factory()->for($this->parent)->create(['pin_hash' => '1357']);

    livewire(ManageChildren::class)
        ->callAction(TestAction::make(EditAction::class)->table($enfant), [
            'prenom' => 'Sacha',
            'pin_hash' => '',
        ])
        ->assertHasNoFormErrors();

    $enfant->refresh();

    expect($enfant->prenom)->toBe('Sacha')
        ->and($enfant->verifierPin('1357'))->toBeTrue();
});
