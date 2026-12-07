<?php

use App\Models\Attempt;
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
    $this->enfant = Child::factory()->create(['prenom' => 'Lise']);
    $this->matiere = Subject::factory()->create();
    $this->notion = Notion::factory()->for(Domain::factory()->for($this->matiere))->create();
});

function surAppareilDeLEnfant(Child $enfant): mixed
{
    session([SessionEnfant::CLE => $enfant->id]);

    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id);
}

/**
 * Séance terminée avec ces résultats (true = juste).
 *
 * @param  list<bool>  $resultats
 */
function seanceAvecResultats(Child $enfant, Notion $notion, array $resultats): PracticeSession
{
    $seance = PracticeSession::factory()->for($enfant)->create([
        'subject_id' => $notion->domain->subject_id,
        'notion_id' => $notion->id,
        'fin' => now(),
    ]);

    foreach ($resultats as $juste) {
        Attempt::factory()->for($seance)->for(Exercise::factory()->for($notion))->create(['correct' => $juste, 'score' => $juste ? 1.0 : 0.0]);
    }

    return $seance;
}

it('endort le hamster sur un appareil que le parent n’a pas encore reconnu', function () {
    $this->get(route('enfant.profils'))
        ->assertOk()
        ->assertSee('data-humeur="attente"', false)
        ->assertSee('Je dors tant qu’un parent');
});

it('accueille l’enfant au choix du profil et réagit à un mauvais code', function () {
    $composant = Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->test('pages::profils')
        ->assertSee('Qui vient travailler avec moi ?')
        ->call('choisir', $this->enfant->id)
        ->assertSee('data-humeur="neutre"', false);

    foreach (str_split('0000') as $chiffre) {
        $composant->call('taper', $chiffre);
    }

    $composant->assertSee('data-humeur="surprise"', false)->assertSee('Oups ! Essaie encore');
});

it('accompagne l’enfant sur l’accueil, la page matière et la progression', function () {
    surAppareilDeLEnfant($this->enfant)->test('pages::accueil')
        ->assertSee('data-hamster-bulle', false);

    surAppareilDeLEnfant($this->enfant)->test('pages::matiere', ['subject' => $this->matiere])
        ->assertSee('data-hamster-bulle', false)
        ->assertSee('Ouvre une notion');

    surAppareilDeLEnfant($this->enfant)->test('pages::progression')
        ->assertSee('data-humeur="attente"', false)
        ->assertSee('Pas encore de séance cette semaine');
});

it('fait la fête au mission accomplie sur l’accueil', function () {
    PracticeSession::factory()->for($this->enfant)->create(['mode' => 'mission', 'subject_id' => null, 'fin' => now()]);

    surAppareilDeLEnfant($this->enfant)->test('pages::accueil')
        ->assertSee('data-humeur="celebration"', false)
        ->assertSee('Mission accomplie !');
});

it('réagit au résultat de la séance sur le bilan', function (array $resultats, string $humeur, string $message) {
    surAppareilDeLEnfant($this->enfant)
        ->test('pages::bilan', ['practiceSession' => seanceAvecResultats($this->enfant, $this->notion, $resultats)])
        ->assertSee("data-humeur=\"{$humeur}\"", false)
        ->assertSee($message);
})->with([
    'sans faute' => [[true, true, true], 'celebration', 'Sans faute !'],
    'difficile' => [[false, false, true, false], 'calme', 'On réessaie tranquillement ?'],
]);

it('montre le hamster sur les pages d’erreur et dans les espaces parent et admin', function () {
    $this->get('/cette-page-n-existe-pas')
        ->assertNotFound()
        ->assertSee('Page introuvable')
        ->assertSee('images/hamster/reflexion.webp');

    $this->get('/parent/login')->assertOk()->assertSee('images/hamster/portrait.webp');
    $this->get('/admin/login')->assertOk()->assertSee('images/hamster/portrait.webp');
});
