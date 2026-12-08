<?php

use App\Exercises\RegistreTypes;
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
        ->assertSee('Exercices à volonté');
});

it('mélange dans une séance autant de jeux que de questionnaires, rédigés et générés', function () {
    $calcul = Notion::factory()->for($this->notion->domain)->create(['slug' => 'maths-faits-numeriques']);
    $rediges = Exercise::factory()->for($calcul)->count(8)->create();

    enTantQueEnfant($this->enfant)
        ->test('pages::matiere', ['subject' => $this->matiere])
        ->call('entrainer', $calcul->id);

    $exercices = Exercise::query()->findMany(PracticeSession::sole()->exercices);

    expect($exercices)->toHaveCount(PracticeSession::TAILLE)
        ->and($exercices->reject(fn (Exercise $exercice): bool => RegistreTypes::estUnQuestionnaire($exercice->type)))->toHaveCount(5)
        ->and($exercices->whereIn('id', $rediges->modelKeys())->count())->toBeBetween(1, 5)
        ->and($exercices->where('source', SourceExercice::Generateur)->where('statut', StatutExercice::Valide)->count())->toBeGreaterThanOrEqual(5);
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
        ->assertSeeHtml('data-humeur="neutre"')
        ->set('reponse.index', 0)
        ->call('valider')
        ->assertSee('Exact !')
        ->assertSeeHtml('data-humeur="succes"')
        ->assertSee('6 × 7 = 42.')
        ->call('suivant')
        ->assertSee('Exercice 2 sur 3')
        ->set('reponse.valeur', '0')
        ->call('valider')
        ->assertSee('C’était vrai.')
        ->assertSeeHtml('data-humeur="erreur"')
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

it('corrige les exercices à glisser-déposer : catégories, ordre et appariement', function () {
    $categories = Exercise::factory()->classement()->for($this->notion)->create();
    $ordre = Exercise::factory()->classementOrdre()->for($this->notion)->create();
    $appariement = Exercise::factory()->appariement()->for($this->notion)->create();
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create([
        'exercices' => [$categories->id, $ordre->id, $appariement->id],
    ]);

    enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->assertSeeHtml('x-data="glisserDeposer({ modele: \'reponse\' })"')
        ->assertSeeHtml('data-cible="categories.1"')
        ->set('reponse.categories', [[0, 2], [1, 3]])
        ->call('valider')
        ->assertSee('Exact !')
        ->assertDontSeeHtml('glisserDeposer')
        ->call('suivant')
        ->assertSeeHtml('data-cible="ordre"')
        ->set('reponse.ordre', [1, 0, 2])
        ->call('valider')
        ->assertSee('Le bon ordre : 1 099 → 1 909 → 9 011.')
        ->call('suivant')
        ->assertSeeHtml('data-cible="paires.0"')
        ->set('reponse.paires', [1, null])
        ->call('valider')
        ->assertSee('Réponds avant de valider.')
        ->set('reponse.paires', [1, 0])
        ->call('valider')
        ->assertSee('Exact !');

    $tentatives = $seance->attempts()->orderBy('id')->get();
    expect($tentatives->pluck('correct')->all())->toBe([true, false, true])
        ->and($tentatives[0]->reponse)->toBe(['categories' => [[0, 2], [1, 3]]])
        ->and($tentatives[1]->score)->toBe(0.5)
        ->and($tentatives[2]->reponseLisible())->toBe('dog → chien · cat → chat');
});

it('corrige les droites graduées, opérations posées, tableaux, écoutes et lectures', function () {
    $types = ['droiteGraduee', 'calculPose', 'conjugaisonTableau', 'ecoute', 'lectureComprehension'];
    $exercices = collect($types)->map(fn (string $etat): Exercise => Exercise::factory()->{$etat}()->for($this->notion)->create());
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create(['exercices' => $exercices->pluck('id')->all()]);

    enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->assertSeeHtml('x-data="droiteGraduee(')
        ->set('reponse.valeur', 0.75)
        ->call('valider')
        ->assertSee('Exact !')
        ->call('suivant')
        ->set('reponse.resultat', [1 => '1', 2 => '8', 3 => '0', 4 => '2'])
        ->call('valider')
        ->assertSee('3 case(s) juste(s) sur 4. 1 234 + 567 = 1 801.')
        ->call('suivant')
        ->set('reponse.formes', ['je suis', 'sommes'])
        ->call('valider')
        ->assertSee('Exact !')
        ->call('suivant')
        ->assertDontSee('Texte entendu')
        ->set('reponse.index', 1)
        ->call('valider')
        ->assertSee('Texte entendu')
        ->call('suivant')
        ->set('reponse.questions.0.index', 1)
        ->call('valider')
        ->assertSee('Réponds avant de valider.')
        ->assertSeeHtml('data-humeur="surprise"')
        ->set('reponse.questions.1.texte', 'dans le poulailler')
        ->call('valider')
        ->assertSee('Exact !');

    expect($seance->attempts()->orderBy('id')->pluck('score')->all())->toBe([1.0, 0.75, 1.0, 1.0, 1.0])
        ->and($seance->attempts()->latest('id')->first()->reponseLisible())->toBe('1. le renard · 2. dans le poulailler');
});

it('corrige une figure de géométrie et la redessine avec les lettres des sommets', function () {
    $exercice = Exercise::factory()->geometrieGuidee()->for($this->notion)->create();
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create(['exercices' => [$exercice->id]]);
    $rectangle = [
        ['type' => 'segment', 'a' => [1, 1], 'b' => [4, 1]],
        ['type' => 'segment', 'a' => [4, 1], 'b' => [4, 3]],
        ['type' => 'segment', 'a' => [4, 3], 'b' => [1, 3]],
        ['type' => 'segment', 'a' => [1, 3], 'b' => [1, 1]],
    ];

    enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->assertSeeHtml('x-data="geometrie(')
        ->call('valider')
        ->assertSee('Réponds avant de valider.')
        ->set('reponse.objets', $rectangle)
        ->call('valider')
        ->assertSee('Tes côtés n’ont pas tous la même longueur : AB = 3 carreaux, BC = 2 carreaux')
        ->assertDontSeeHtml('x-data="geometrie(')
        ->assertSeeHtml('>C</text>');

    expect($seance->attempts()->sole())
        ->score->toBe(0.5)
        ->reponseLisible()->toBe('4 segments');
});

it('corrige des étiquettes posées sur une carte et montre leur bonne place', function () {
    $exercice = Exercise::factory()->carteZones()->for($this->notion)->create();
    $seance = PracticeSession::factory()->for($this->enfant)->for($this->matiere)->create(['exercices' => [$exercice->id]]);

    enTantQueEnfant($this->enfant)
        ->test('pages::seance', ['practiceSession' => $seance])
        ->assertSeeHtml('x-data="zonesSvg(')
        ->assertSeeHtml('data-zone="afrique" tabindex="0" role="button"')
        ->set('reponse.placements', ['afrique', 'europe', null])
        ->call('valider')
        ->assertSee('Réponds avant de valider.')
        ->set('reponse.placements', ['afrique', 'europe', 'asie'])
        ->call('valider')
        ->assertSee('1 sur 3. « Asie » et « Europe » ne sont pas à la bonne place.')
        ->assertSeeHtml('data-zone="afrique" data-etat="juste"')
        ->assertSeeHtml('data-zone="asie" data-etat="manque"');

    expect($seance->attempts()->sole())
        ->score->toEqualWithDelta(1 / 3, 0.001)
        ->reponseLisible()->toBe('Afrique → l’Afrique · Asie → l’Europe · Europe → l’Asie');
});
