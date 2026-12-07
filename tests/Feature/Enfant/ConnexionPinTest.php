<?php

use App\Models\Child;
use App\Models\User;
use App\Support\AppareilDeConfiance;
use App\Support\SessionEnfant;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function surAppareilDe(User $parent): Testable
{
    return Livewire::withCookie(AppareilDeConfiance::COOKIE, (string) $parent->id)->test('pages::profils');
}

function taperPin(Testable $composant, string $pin): Testable
{
    foreach (str_split($pin) as $chiffre) {
        $composant->call('taper', $chiffre);
    }

    return $composant;
}

it('demande une connexion parent sur un appareil inconnu', function () {
    Livewire::test('pages::profils')
        ->assertSee('Cet appareil n’est pas encore reconnu', false);
});

it('affiche uniquement les profils du parent de l’appareil', function () {
    $parent = User::factory()->create();
    Child::factory()->for($parent)->create(['prenom' => 'Camille']);
    Child::factory()->create(['prenom' => 'Intrus']);

    surAppareilDe($parent)
        ->assertSee('Qui es-tu ?', false)
        ->assertSee('Camille')
        ->assertDontSee('Intrus');
});

it('connecte l’enfant avec le bon PIN', function () {
    $enfant = Child::factory()->create(['pin_hash' => '4821', 'theme_slug' => 'station']);

    $composant = surAppareilDe($enfant->user)->call('choisir', $enfant->id);

    taperPin($composant, '4821')->assertRedirect(route('enfant.accueil'));

    expect(session(SessionEnfant::CLE))->toBe($enfant->id);
});

it('fait choisir son univers à l’enfant à sa première connexion', function () {
    $enfant = Child::factory()->create(['pin_hash' => '4821', 'theme_slug' => null]);

    $composant = surAppareilDe($enfant->user)->call('choisir', $enfant->id);

    taperPin($composant, '4821')->assertRedirect(route('enfant.univers'));
});

it('refuse un mauvais PIN', function () {
    $enfant = Child::factory()->create(['pin_hash' => '4821']);

    $composant = surAppareilDe($enfant->user)->call('choisir', $enfant->id);

    taperPin($composant, '0000')
        ->assertSet('pin', '')
        ->assertSee('Ce n’est pas le bon code', false)
        ->assertNoRedirect();

    expect(session(SessionEnfant::CLE))->toBeNull();
});

it('bloque après 5 essais ratés, même avec le bon PIN', function () {
    $enfant = Child::factory()->create(['pin_hash' => '4821']);

    $composant = surAppareilDe($enfant->user)->call('choisir', $enfant->id);

    foreach (range(1, 5) as $essai) {
        taperPin($composant, '0000');
    }

    taperPin($composant, '4821')
        ->assertSee('Trop d’essais', false)
        ->assertNoRedirect();

    expect(session(SessionEnfant::CLE))->toBeNull();
});

it('ne permet pas de choisir l’enfant d’un autre parent', function () {
    $parent = User::factory()->create();
    $autre = Child::factory()->create();

    surAppareilDe($parent)
        ->call('choisir', $autre->id)
        ->assertSet('enfantId', null);
});

it('ignore les touches qui ne sont pas des chiffres', function () {
    $enfant = Child::factory()->create();

    surAppareilDe($enfant->user)
        ->call('choisir', $enfant->id)
        ->call('taper', 'a')
        ->call('taper', '12')
        ->assertSet('pin', '');
});
