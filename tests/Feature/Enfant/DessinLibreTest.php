<?php

use App\Exercises\StatutDessin;
use App\Models\Attempt;
use App\Models\Child;
use App\Models\Drawing;
use App\Models\Exercise;
use App\Models\NotionMastery;
use App\Models\PracticeSession;
use App\Models\User;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * Image PNG encodée comme l'ardoise l'envoie.
 */
function ardoisePng(int $largeur = 80, int $hauteur = 56): string
{
    $image = imagecreatetruecolor($largeur, $hauteur);
    ob_start();
    imagepng($image);

    return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
}

beforeEach(function () {
    Storage::fake('local');

    $this->enfant = Child::factory()->create();
    $this->exercice = Exercise::factory()->dessinLibre()->create();
    $this->seance = PracticeSession::factory()->for($this->enfant)->create(['exercices' => [$this->exercice->id], 'notion_id' => $this->exercice->notion_id]);

    $this->withSession([SessionEnfant::CLE => $this->enfant->id]);
});

it('envoie un dessin au parent sans le noter, et le range sur le disque privé', function () {
    Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->test('pages::seance', ['practiceSession' => $this->seance])
        ->assertSeeHtml('x-data="dessinLibre(')
        ->assertSee('Ton dessin doit montrer :')
        ->set('reponse.image', 'data:image/png;base64,'.base64_encode('pas une image'))
        ->call('valider')
        ->assertSee('Réponds avant de valider.')
        ->set('reponse.image', ardoisePng(1600, 900))
        ->call('valider')
        ->assertSee('Réponds avant de valider.')
        ->set('reponse.image', ardoisePng())
        ->call('valider')
        ->assertSee('Bien reçu !')
        ->assertSee('Dessin envoyé ! Ton parent va le regarder')
        ->assertSeeHtml('/dessins/')
        ->assertSet('reponse.image', null);

    $dessin = Drawing::sole();

    expect($dessin->statut)->toBe(StatutDessin::EnAttente)
        ->and($dessin->attempt)->correct->toBeNull()->reponse->toBe([])
        ->and($dessin->chemin_png)->toBe("drawings/{$this->enfant->id}/{$dessin->attempt_id}.png");

    Storage::disk('local')->assertExists($dessin->chemin_png);
});

it('ne compte le dessin dans la progression qu’après la correction du parent', function () {
    $tentative = Attempt::factory()->for($this->seance)->for($this->exercice)->create(['correct' => null, 'score' => 0, 'reponse' => []]);
    $dessin = Drawing::factory()->for($tentative)->create();
    $this->seance->terminer();

    expect($this->seance->fresh()->score)->toBe(0.0)
        ->and(NotionMastery::query()->where('child_id', $this->enfant->id)->exists())->toBeFalse();

    $dessin->corriger([1], 3, 'Très joli !');

    expect($dessin->fresh())
        ->statut->toBe(StatutDessin::Corrige)
        ->criteres->toBe([1])
        ->note_parent->toBe(3)
        ->and($tentative->fresh())->score->toBe(0.5)->correct->toBeFalse()
        ->and($this->seance->fresh()->score)->toBe(0.5)
        ->and(NotionMastery::query()->where('child_id', $this->enfant->id)->sole()->score)->toBeGreaterThan(0);
});

it('montre l’image du dessin à l’enfant et à son parent seulement', function () {
    $dessin = Drawing::factory()->for(Attempt::factory()->for($this->seance)->for($this->exercice)->state(['correct' => null, 'score' => 0]))->create();
    Storage::disk('local')->put($dessin->chemin_png, 'png');

    $this->withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->get(route('dessins.image', $dessin))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png');

    $this->flushSession();
    $this->actingAs($this->enfant->user)->get(route('dessins.image', $dessin))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('dessins.image', $dessin))->assertNotFound();
});

it('refuse l’image à un autre enfant', function () {
    $dessin = Drawing::factory()->for(Attempt::factory()->for($this->seance)->for($this->exercice)->state(['correct' => null, 'score' => 0]))->create();
    $autre = Child::factory()->for($this->enfant->user)->create();

    $this->withSession([SessionEnfant::CLE => $autre->id])
        ->withCookie(AppareilDeConfiance::COOKIE, (string) $autre->user_id)
        ->get(route('dessins.image', $dessin))
        ->assertNotFound();
});

it('montre à l’enfant ses dessins et le retour de son parent', function () {
    $tentative = Attempt::factory()->for($this->seance)->for($this->exercice)->create(['correct' => null, 'score' => 0, 'reponse' => []]);
    $dessin = Drawing::factory()->for($tentative)->create();
    $dessin->corriger([0], 2, 'Il manque les légendes.');
    $autre = Drawing::factory()->create();

    Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->test('pages::dessins')
        ->assertSee('Corrigé')
        ->assertSee("«\u{00A0}Il manque les légendes.\u{00A0}»")
        ->assertSee('2 étoiles sur 3')
        ->assertSeeHtml(route('dessins.image', $dessin))
        ->assertDontSeeHtml(route('dessins.image', $autre));
});
