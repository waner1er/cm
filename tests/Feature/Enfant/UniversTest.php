<?php

use App\Models\Child;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Livewire\Livewire;

function connecterDansSonUnivers(Child $enfant): mixed
{
    session([SessionEnfant::CLE => $enfant->id]);

    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id);
}

it('enregistre l’univers choisi et ramène l’enfant à l’accueil', function () {
    $enfant = Child::factory()->create(['theme_slug' => null]);

    connecterDansSonUnivers($enfant)->test('pages::univers')
        ->assertSee('Avant de commencer, choisis ton univers')
        ->call('choisir', 'station')
        ->assertRedirect(route('enfant.accueil'));

    expect($enfant->fresh()->theme_slug)->toBe('station');
});

it('refuse un univers inconnu', function () {
    $enfant = Child::factory()->create(['theme_slug' => 'explorateurs']);

    connecterDansSonUnivers($enfant)->test('pages::univers')
        ->call('choisir', 'pirates')
        ->assertStatus(422);

    expect($enfant->fresh()->theme_slug)->toBe('explorateurs');
});

it('habille l’espace enfant aux couleurs et au vocabulaire de son univers', function (?string $univers, string $attendu, string $seanceDuJour) {
    $enfant = Child::factory()->create(['theme_slug' => $univers]);

    $reponse = $this->withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id)
        ->withSession([SessionEnfant::CLE => $enfant->id])
        ->get(route('enfant.accueil'));

    $reponse->assertOk()
        ->assertSee("data-univers=\"{$attendu}\"", false)
        ->assertSee("data-decor=\"{$attendu}\"", false)
        ->assertSee($seanceDuJour);

    expect(substr_count($reponse->getContent(), 'data-decor='))->toBe(1);
})->with([
    'station spatiale' => ['station', 'station', 'Mission du jour'],
    'enquêteurs' => ['enqueteurs', 'enqueteurs', 'Enquête du jour'],
    'inventeurs' => ['inventeurs', 'inventeurs', 'Expérience du jour'],
    'pas encore choisi' => [null, 'explorateurs', 'Expédition du jour'],
]);
