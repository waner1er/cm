<?php

use App\Exercises\StatutExercice;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\PracticeSession;

it('complète une séance avec des exercices rédigés quand le réservoir manque de tirages', function () {
    $notion = Notion::factory()->create(['slug' => 'sciences-programmation']);
    Exercise::factory()->count(8)->for($notion)->create(['statut' => StatutExercice::Valide]);

    expect(PracticeSession::tirerExercices($notion, 10, 1))->toHaveCount(10);
});
