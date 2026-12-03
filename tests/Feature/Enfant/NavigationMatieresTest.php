<?php

use App\Models\Child;
use App\Models\Domain;
use App\Models\Notion;
use App\Models\Subject;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;

beforeEach(function () {
    $this->enfant = Child::factory()->create();
    $this->withCookie(AppareilDeConfiance::COOKIE, (string) $this->enfant->user_id)
        ->withSession([SessionEnfant::CLE => $this->enfant->id]);
});

it('liste les matières sur l’accueil, dans l’ordre du programme', function () {
    $maths = Subject::factory()->create(['nom' => 'Mathématiques', 'ordre' => 2]);
    Subject::factory()->create(['nom' => 'Français', 'ordre' => 1]);

    $this->get(route('enfant.accueil'))
        ->assertOk()
        ->assertSeeInOrder(['Français', 'Mathématiques'])
        ->assertSee(route('enfant.matiere', $maths));
});

it('affiche les onglets, les domaines et les notions d’une matière', function () {
    $maths = Subject::factory()->create(['nom' => 'Mathématiques']);
    $francais = Subject::factory()->create(['nom' => 'Français']);
    $domaine = Domain::factory()->for($maths)->create(['nom' => 'Nombres et calcul']);
    Notion::factory()->for($domaine)->create([
        'titre' => 'Fractions simples',
        'objectifs' => ['Comparer deux fractions de même dénominateur'],
    ]);
    $autre = Notion::factory()->for(Domain::factory()->for($francais))->create(['titre' => 'Le passé composé']);

    $this->get(route('enfant.matiere', $maths))
        ->assertOk()
        ->assertSee(route('enfant.matiere', $francais))
        ->assertSee('Nombres et calcul')
        ->assertSee('Fractions simples')
        ->assertSee('Comparer deux fractions de même dénominateur')
        ->assertDontSee($autre->titre);
});

it('trouve une matière par son slug et renvoie 404 sinon', function () {
    Subject::factory()->create(['slug' => 'mathematiques']);

    $this->get('/matieres/mathematiques')->assertOk();
    $this->get('/matieres/inconnue')->assertNotFound();
});

it('réserve les matières à un enfant connecté', function () {
    $maths = Subject::factory()->create();

    $this->flushSession();

    $this->get(route('enfant.matiere', $maths))->assertRedirect(route('enfant.profils'));
});
