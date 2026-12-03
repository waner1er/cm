<?php

use App\Models\User;
use App\Support\AppareilDeConfiance;
use Filament\Auth\Pages\Login;
use Filament\Auth\Pages\Register;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cookie;

use function Pest\Livewire\livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('parent'));
});

it('connecte un parent et marque l’appareil de confiance', function () {
    $parent = User::factory()->create();

    livewire(Login::class)
        ->fillForm(['email' => $parent->email, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $this->assertAuthenticatedAs($parent);
    expect(Cookie::queued(AppareilDeConfiance::COOKIE)?->getValue())->toBe((string) $parent->id);
});

it('refuse un mauvais mot de passe', function () {
    $parent = User::factory()->create();

    livewire(Login::class)
        ->fillForm(['email' => $parent->email, 'password' => 'mauvais'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest();
});

it('inscrit un nouveau parent', function () {
    livewire(Register::class)
        ->fillForm([
            'name' => 'Nouveau parent',
            'email' => 'nouveau@example.com',
            'password' => 'motdepasse-solide',
            'passwordConfirmation' => 'motdepasse-solide',
        ])
        ->call('register')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('users', ['email' => 'nouveau@example.com', 'is_admin' => false]);
});

it('propose la réinitialisation du mot de passe', function () {
    $this->get('/parent/password-reset/request')->assertOk();
});

it('redirige un visiteur vers la connexion parent', function () {
    $this->get('/parent')->assertRedirect('/parent/login');
});

it('ouvre l’espace parent à tout parent connecté', function () {
    $this->actingAs(User::factory()->create())->get('/parent')->assertOk();
});

it('réserve l’administration aux admins', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
});
