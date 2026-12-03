<?php

use App\Models\Exercise;
use App\Models\Notion;
use Database\Seeders\ExercicesDemoSeeder;

it('crée des exercices valides pour chaque notion de démonstration, sans doublon à la relance', function () {
    $slugs = array_keys(ExercicesDemoSeeder::exercices());

    foreach ($slugs as $slug) {
        Notion::factory()->create(['slug' => $slug]);
    }

    $this->seed(ExercicesDemoSeeder::class);
    $this->seed(ExercicesDemoSeeder::class);

    $attendu = array_sum(array_map(count(...), ExercicesDemoSeeder::exercices()));
    expect(Exercise::query()->valides()->count())->toBe($attendu);
});
