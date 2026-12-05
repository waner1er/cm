<?php

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Models\Child;
use App\Models\Domain;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\PracticeSession;
use App\Models\Subject;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Livewire\Livewire;

beforeEach(function () {
    $this->enfant = Child::factory()->create();
    $this->matiere = Subject::factory()->create(['nom' => 'Mathématiques']);
    $this->notion = Notion::factory()->for(Domain::factory()->for($this->matiere))->create(['titre' => 'Tables de multiplication']);

    $this->withSession([SessionEnfant::CLE => $this->enfant->id]);
});

function enTantQueEnfant(Child $enfant): mixed
{
    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id);
}

it('propose de s’entraîner seulement sur les notions qui ont des exercices validés', function () {
    Exercise::factory()->for($this->notion)->create();
    $sansExercice = Notion::factory()->for($this->notion->domain)->create(['titre' => 'Les fractions']);
    Exercise::factory()->brouillon()->for($sansExercice)->create();

    enTantQueEnfant($this->enfant)
        ->test('pages::matiere', ['subject' => $this->matiere])
        ->assertSeeHtml('wire:click="entrainer('.$this->notion->id.')"')
        ->assertDontSeeHtml('wire:click="entrainer('.$sansExercice->id.')"');
});

it('lance une séance avec les seuls exercices validés de la notion', function () {
    $valides = Exercise::factory()->for($this->notion)->count(2)->create();
    Exercise::factory()->brouillon()->for($this->notion)->create();

    enTantQueEnfant($this->enfant)
        ->test('pages::matiere', ['subject' => $this->matiere])
        ->call('entrainer', $this->notion->id)
        ->assertRedirect(route('enfant.seance', PracticeSession::sole()));

    $seance = PracticeSession::sole();
    expect($seance->child_id)->toBe($this->enfant->id)
        ->and($seance->notion_id)->toBe($this->notion->id)
        ->and($seance->exercices)->toEqualCanonicalizing($valides->pluck('id')->all());
});

it('propose de s’entraîner sur une notion de calcul qui a un générateur, même sans exercice rédigé', function () {
    $calcul = Notion::factory()->for($this->notion->domain)->create(['slug' => 'maths-faits-numeriques']);

    enTantQueEnfant($this->enfant)
        ->test('pages::matiere', ['subject' => $this->matiere])
        ->assertSeeHtml('wire:click="entrainer('.$calcul->id.')"')
        ->assertSee('Calculs à volonté');
});

it('complète par le générateur une séance qui prend au plus la moitié d’exercices rédigés', function () {
    $calcul = Notion::factory()->for($this->notion->domain)->create(['slug' => 'maths-faits-numeriques']);
    $rediges = Exercise::factory()->for($calcul)->count(8)->create();

    enTantQueEnfant($this->enfant)
        ->test('pages::matiere', ['subject' => $this->matiere])
        ->call('entrainer', $calcul->id);

    $exercices = Exercise::query()->findMany(PracticeSession::sole()->exercices);

    expect($exercices)->toHaveCount(PracticeSession::TAILLE)
        ->and($exercices->whereIn('id', $rediges->modelKeys()))->toHaveCount(5)
        ->and($exercices->where('source', SourceExercice::Generateur)->where('statut', StatutExercice::Valide))->toHaveCount(5);
});

it('déroule une séance complète jusqu’au bilan', function () {
    $qcm = Exercise::factory()->for($this->notion)->create([
        'payload' => ['question' => 'Combien font 6 × 7 ?', 'choix' => ['42', '48', '36']],
        'solution' => ['index' => 0],
        'explication' => '6 × 7 = 42.',
    ]);
    $vraiFaux = Exercise::factory()->vraiFaux(true)->for($this->notion)->create(['explication' => 'Le Soleil produit sa propre lumière.']);
    $saisie = Exercise::factory()->saisieCourte('300')->for($this->notion)->create(['indice' => '1 m = 100 cm.']);
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create([
        'notion_id' => $this->notion->id,
        'exercices' => [$qcm->id, $vraiFaux->id, $saisie->id],
    ]);

    $page = enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->assertSee('Exercice 1 sur 3')
        ->assertSee('Combien font 6 × 7 ?')
        ->set('reponse.index', 0)
        ->call('valider')
        ->assertSee('Exact !')
        ->assertSee('6 × 7 = 42.')
        ->call('suivant')
        ->assertSee('Exercice 2 sur 3')
        ->set('reponse.valeur', '0')
        ->call('valider')
        ->assertSee('C’était vrai.')
        ->assertSee('Le Soleil produit sa propre lumière.')
        ->call('suivant')
        ->call('afficherIndice')
        ->assertSee('1 m = 100 cm.')
        ->set('reponse.texte', ' 300 ')
        ->call('valider')
        ->assertSee('Exact !')
        ->call('suivant')
        ->assertRedirect(route('enfant.bilan', $seance));

    $tentatives = $seance->attempts()->orderBy('id')->get();
    expect($tentatives->pluck('exercise_id')->all())->toBe([$qcm->id, $vraiFaux->id, $saisie->id])
        ->and($tentatives->pluck('correct')->all())->toBe([true, false, true])
        ->and($tentatives->pluck('indice_utilise')->all())->toBe([false, false, true])
        ->and($tentatives[0]->reponse)->toBe(['index' => 0]);

    $seance->refresh();
    expect($seance->estTerminee())->toBeTrue()
        ->and($seance->score)->toBe(0.667);

    enTantQueEnfant($this->enfant)
        ->test('pages::bilan', ['practiceSession' => $seance])
        ->assertSee('2 réponses justes sur 3')
        ->assertSee('+17 points');
});

it('refuse de corriger un exercice sans réponse', function () {
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create([
        'exercices' => [Exercise::factory()->for($this->notion)->create()->id],
    ]);

    enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->call('valider')
        ->assertHasErrors('reponse')
        ->assertSee('Réponds avant de valider.')
        ->call('suivant')
        ->assertSee('Exercice 1 sur 1');

    expect($seance->attempts()->count())->toBe(0);
});

it('donne un score partiel à un texte à trous à moitié juste', function () {
    $exercice = Exercise::factory()->for($this->notion)->create([
        'type' => 'texte_a_trous',
        'payload' => ['texte' => 'Nous ___ et vous ___.'],
        'solution' => ['trous' => [['chantons'], ['dansez']]],
    ]);
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create(['exercices' => [$exercice->id]]);

    enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->set('reponse.trous', ['chantons', 'dansons'])
        ->call('valider')
        ->assertSee('Presque.');

    expect($seance->attempts()->sole())->correct->toBeFalse()->score->toBe(0.5);
});

it('cache la séance d’un autre enfant', function () {
    $autre = PracticeSession::factory()->for($this->matiere)->create([
        'exercices' => [Exercise::factory()->for($this->notion)->create()->id],
    ]);

    $this->withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->get(route('enfant.seance', $autre))
        ->assertNotFound();
});

it('renvoie vers la séance tant qu’elle n’est pas terminée', function () {
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create([
        'exercices' => [Exercise::factory()->for($this->notion)->create()->id],
    ]);

    enTantQueEnfant($this->enfant)
        ->test('pages::bilan', ['practiceSession' => $seance])
        ->assertRedirect(route('enfant.seance', $seance));
});
