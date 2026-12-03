<?php

use App\Models\Child;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Livewire\Livewire;

it('renvoie vers le choix du profil sans enfant connecté', function () {
    $this->get(route('enfant.accueil'))->assertRedirect(route('enfant.profils'));
});

it('accueille l’enfant connecté sur l’appareil de son parent', function () {
    $enfant = Child::factory()->create(['prenom' => 'Camille']);

    $this->withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id)
        ->withSession([SessionEnfant::CLE => $enfant->id])
        ->get(route('enfant.accueil'))
        ->assertOk()
        ->assertSee('Bonjour Camille');
});

it('refuse un enfant qui n’appartient pas au parent de l’appareil', function () {
    $enfant = Child::factory()->create();
    $autre = Child::factory()->create();

    $this->withCookie(AppareilDeConfiance::COOKIE, (string) $autre->user_id)
        ->withSession([SessionEnfant::CLE => $enfant->id])
        ->get(route('enfant.accueil'))
        ->assertRedirect(route('enfant.profils'));
});

it('permet de changer de profil', function () {
    $enfant = Child::factory()->create();
    session([SessionEnfant::CLE => $enfant->id]);

    Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $enfant->user_id)
        ->test('pages::accueil')
        ->call('changerDeProfil')
        ->assertRedirect(route('enfant.profils'));

    expect(session(SessionEnfant::CLE))->toBeNull();
});
