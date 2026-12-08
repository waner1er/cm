<?php

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Models\Child;
use App\Models\Exercise;
use App\Models\Notion;
use Tests\TestCase;

/*
 * Hors de tests/Feature : `migrate:fresh` ne peut pas tourner dans la transaction de RefreshDatabase (SQLite refuse le VACUUM).
 * La base en mémoire est neuve à chaque test.
 */
pest()->extend(TestCase::class);

it('vide la base puis la remplit avec des exercices jouables dans toutes les matières', function () {
    $this->artisan('migrate');
    Child::factory()->create(['prenom' => 'Ancien profil']);

    $this->artisan('cm:reinitialiser', ['--force' => true, '--exemples' => 1])
        ->expectsOutputToContain('Camille, code 1234')
        ->assertSuccessful();

    expect(Child::query()->pluck('prenom')->all())->toBe(['Camille'])
        ->and(Exercise::query()->where('statut', '!=', StatutExercice::Valide)->count())->toBe(0)
        ->and(Exercise::query()->where('source', SourceExercice::Generateur)->count())->toBeGreaterThan(0)
        ->and(Notion::query()->entrainables()->with('domain.subject')->get()->pluck('domain.subject.slug')->unique()->count())->toBe(7);
});
