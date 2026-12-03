<?php

use App\Filament\Resources\Notions\Pages\ManageNotions;
use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use App\Models\Domain;
use App\Models\Notion;
use App\Models\Subject;
use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->admin()->create());
});

it('liste les matières et leurs compteurs', function () {
    $matieres = Subject::factory()->count(2)->create();

    livewire(ManageSubjects::class)
        ->assertOk()
        ->assertCanSeeTableRecords($matieres);
});

it('filtre les notions par matière', function () {
    $maths = Notion::factory()->for(Domain::factory()->for($matiere = Subject::factory()->create()))->create();
    $francais = Notion::factory()->create();

    livewire(ManageNotions::class)
        ->assertCanSeeTableRecords([$maths, $francais])
        ->filterTable('matiere', $matiere->id)
        ->assertCanSeeTableRecords([$maths])
        ->assertCanNotSeeTableRecords([$francais]);
});

it('ajuste le titre, les objectifs et la période d’une notion', function () {
    $notion = Notion::factory()->create(['periode' => 'P1']);
    $annulerFakeRepeater = Repeater::fake();

    livewire(ManageNotions::class)
        ->callAction(TestAction::make(EditAction::class)->table($notion), [
            'titre' => 'Fractions simples',
            'objectifs' => [['objectif' => 'Comparer deux fractions'], ['objectif' => 'Placer une fraction sur une droite']],
            'periode' => 'P3',
            'types_exercices' => ['qcm', 'droite_graduee'],
        ])
        ->assertHasNoFormErrors();

    $annulerFakeRepeater();

    expect($notion->refresh())
        ->titre->toBe('Fractions simples')
        ->objectifs->toBe(['Comparer deux fractions', 'Placer une fraction sur une droite'])
        ->periode->toBe('P3')
        ->types_exercices->toBe(['qcm', 'droite_graduee']);
});

it('cherche et trie les notions par matière', function () {
    // Même nom de domaine : la table est groupée par domaine, seul le tri par matière doit jouer.
    $maths = Notion::factory()->for(Domain::factory()->for(Subject::factory()->create(['nom' => 'Mathématiques']))->state(['nom' => 'Vocabulaire']))->create();
    $anglais = Notion::factory()->for(Domain::factory()->for(Subject::factory()->create(['nom' => 'Anglais']))->state(['nom' => 'Vocabulaire']))->create();

    livewire(ManageNotions::class)
        ->sortTable('domain.subject.nom')
        ->assertCanSeeTableRecords([$anglais, $maths], inOrder: true)
        ->searchTable('Mathé')
        ->assertCanSeeTableRecords([$maths])
        ->assertCanNotSeeTableRecords([$anglais]);
});
