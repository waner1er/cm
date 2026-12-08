<?php

use App\Exercises\Generators\Generateur;
use App\Exercises\RegistreTypes;
use App\Jeux\Catalogue;
use App\Jeux\Jeu;
use App\Jeux\Palmares;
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
    $this->withSession([SessionEnfant::CLE => $this->enfant->id]);
});

/**
 * Crée la matière du jeu et les notions de ses sources (les manches s'enregistrent dans leur notion).
 */
function preparerJeu(Jeu $jeu): Subject
{
    $matiere = Subject::query()->firstWhere('slug', $jeu->matiere) ?? Subject::factory()->create(['slug' => $jeu->matiere]);
    $domaine = Domain::factory()->for($matiere)->create();

    foreach (app(Catalogue::class)->sources($jeu) as $source) {
        Notion::query()->firstWhere('slug', $source->notion()) ?? Notion::factory()->for($domaine)->create(['slug' => $source->notion()]);
    }

    return $matiere;
}

function jouerEnTantQue(Child $enfant): mixed
{
    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id);
}

it('tire des manches valides et toutes différentes à chaque niveau', function (string $slug) {
    $catalogue = app(Catalogue::class);
    $jeu = $catalogue->trouver($slug);
    preparerJeu($jeu);

    foreach ([1, 2, 3] as $niveau) {
        $exercices = Exercise::query()->findMany($catalogue->tirer($jeu, $niveau));

        expect($exercices)->toHaveCount($jeu->manches);

        foreach ($exercices as $exercice) {
            expect(app(RegistreTypes::class)->valider($exercice->type, $exercice->payload, $exercice->solution))->toBe([]);
        }
    }
})->with(fn (): array => array_map(
    fn (Jeu $jeu): string => $jeu->slug,
    array_values(array_filter(Catalogue::definitions(), fn (Jeu $jeu): bool => $jeu->type === null)),
));

it('trouve une source à chaque jeu du catalogue', function () {
    $catalogue = app(Catalogue::class);

    foreach (Catalogue::definitions() as $jeu) {
        if ($jeu->type === null) {
            expect($catalogue->sources($jeu))->not->toBeEmpty("Le jeu {$jeu->slug} n'a pas de source.")
                ->each->toBeInstanceOf(Generateur::class);
        }
    }

    expect(array_unique(array_map(fn (Jeu $jeu): string => $jeu->slug, Catalogue::definitions())))->toHaveCount(count(Catalogue::definitions()));
});

it('tire les manches d’un jeu de banque dans les notions qui suivent son motif', function () {
    $carte = Notion::factory()->create(['slug' => 'hg-se-deplacer']);
    $autre = Notion::factory()->create(['slug' => 'sciences-ombres']);
    $attendus = Exercise::factory()->count(3)->for($carte)->create(['type' => 'carte_zones']);
    Exercise::factory()->for($autre)->create(['type' => 'carte_zones']);

    $catalogue = app(Catalogue::class);

    expect($catalogue->tirer($catalogue->trouver('carte-eclair'), 1)->sort()->values()->all())
        ->toBe($attendus->modelKeys());
});

it('n’ouvre le niveau suivant qu’après presque toutes les manches réussies', function () {
    $jeu = app(Catalogue::class)->trouver('calcul-eclair');
    preparerJeu($jeu);

    expect(PracticeSession::demarrerJeu($this->enfant, 'calcul-eclair', 2))->toBeNull();

    $partie = PracticeSession::demarrerJeu($this->enfant, 'calcul-eclair', 1);
    expect($partie->mode)->toBe('jeu')
        ->and($partie->niveau)->toBe(1)
        ->and($partie->exercices)->toHaveCount(10);

    foreach ($partie->exercices as $rang => $exercice) {
        $partie->attempts()->create(['exercise_id' => $exercice, 'reponse' => [], 'correct' => $rang < 7, 'score' => $rang < 7 ? 1 : 0]);
    }
    $partie->terminer();

    expect(Palmares::pour($this->enfant)->etoiles('calcul-eclair', 1))->toBe(1)
        ->and(PracticeSession::demarrerJeu($this->enfant, 'calcul-eclair', 2))->toBeNull();

    $partie->attempts()->whereIn('exercise_id', array_slice($partie->exercices, 7, 1))->update(['correct' => true]);

    expect(Palmares::pour($this->enfant)->etoiles('calcul-eclair', 1))->toBe(2)
        ->and(PracticeSession::demarrerJeu($this->enfant, 'calcul-eclair', 2)?->niveau)->toBe(2);
});

it('compte une manche ratée quand le chrono est écoulé', function () {
    preparerJeu(app(Catalogue::class)->trouver('calcul-eclair'));
    $partie = PracticeSession::demarrerJeu($this->enfant, 'calcul-eclair', 1);

    $page = jouerEnTantQue($this->enfant)
        ->test('pages::seance', ['practiceSession' => $partie])
        ->assertSee('Manche 1 sur 10')
        ->assertSeeHtml('x-data="chrono(20)"')
        ->assertDontSee('Voir un indice')
        ->call('tempsEcoule')
        ->assertSet('correction', null);

    $this->travel(20)->seconds();

    $page->call('tempsEcoule')
        ->assertSee('Temps écoulé !');

    expect($partie->attempts()->sole())->correct->toBeFalse()->score->toBe(0.0);

    $page->call('suivant');
    $this->travel(30)->seconds();

    $page
        ->set('reponse.texte', '1')
        ->call('valider')
        ->assertSee('Temps écoulé !');
});

it('affiche le score, les étoiles et le niveau suivant à la fin de la partie', function () {
    preparerJeu(app(Catalogue::class)->trouver('pyramide'));
    $partie = PracticeSession::demarrerJeu($this->enfant, 'pyramide', 1);

    foreach ($partie->exercices as $exercice) {
        $partie->attempts()->create(['exercise_id' => $exercice, 'reponse' => [], 'correct' => true, 'score' => 1]);
    }
    $partie->terminer();

    jouerEnTantQue($this->enfant)
        ->test('pages::bilan', ['practiceSession' => $partie])
        ->assertSee('6 manches réussies sur 6')
        ->assertSee('3 étoiles sur 3')
        ->assertSee('Niveau 2 →')
        ->call('niveauSuivant')
        ->assertRedirect(route('enfant.seance', PracticeSession::query()->latest('id')->first()));
});

it('propose les jeux sur la page Jeux et lance une partie', function () {
    $matiere = preparerJeu(app(Catalogue::class)->trouver('caisse'));

    $this->withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->get(route('enfant.jeux'))
        ->assertOk()
        ->assertSee('La caisse')
        ->assertSee('Le compte est bon')
        ->assertSee('Niveau 3');

    jouerEnTantQue($this->enfant)
        ->test('pages::jeux')
        ->call('jouer', 'caisse', 1)
        ->assertRedirect(route('enfant.seance', PracticeSession::query()->sole()));

    jouerEnTantQue($this->enfant)
        ->test('pages::jeux')
        ->call('jouer', 'caisse', 3)
        ->assertNotFound();

    jouerEnTantQue($this->enfant)
        ->test('pages::matiere', ['subject' => $matiere])
        ->assertDontSee('La caisse');
});

it('ne montre que les jeux de la matière choisie dans le bandeau', function () {
    $catalogue = app(Catalogue::class);
    $maths = preparerJeu($catalogue->trouver('caisse'));
    $maths->update(['ordre' => 1]);
    $francais = preparerJeu($catalogue->trouver('conjugaison-eclair'));
    $francais->update(['ordre' => 2]);

    jouerEnTantQue($this->enfant)
        ->test('pages::jeux')
        ->assertSee('La caisse')
        ->assertDontSee($catalogue->trouver('conjugaison-eclair')->titre)
        ->call('choisirMatiere', $francais->slug)
        ->assertSet('matiere', $francais->slug)
        ->assertSee($catalogue->trouver('conjugaison-eclair')->titre)
        ->assertDontSee('La caisse')
        ->call('choisirMatiere', 'inconnue')
        ->assertSet('matiere', $francais->slug);
});
