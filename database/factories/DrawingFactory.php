<?php

namespace Database\Factories;

use App\Exercises\StatutDessin;
use App\Models\Attempt;
use App\Models\Drawing;
use App\Models\Exercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Drawing>
 */
class DrawingFactory extends Factory
{
    /**
     * Dessin envoyé, en attente de correction (le PNG n'est pas écrit : à faire dans le test si besoin).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attempt_id' => Attempt::factory()->state([
                'exercise_id' => Exercise::factory()->dessinLibre(),
                'reponse' => [],
                'correct' => null,
                'score' => 0,
            ]),
            'chemin_png' => fn (array $attributs): string => "drawings/test/{$attributs['attempt_id']}.png",
            'statut' => StatutDessin::EnAttente,
        ];
    }
}
