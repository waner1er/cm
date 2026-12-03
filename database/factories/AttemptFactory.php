<?php

namespace Database\Factories;

use App\Models\Attempt;
use App\Models\Exercise;
use App\Models\PracticeSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attempt>
 */
class AttemptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'practice_session_id' => PracticeSession::factory(),
            'exercise_id' => Exercise::factory(),
            'reponse' => ['index' => 0],
            'correct' => true,
            'score' => 1,
            'duree_ms' => fake()->numberBetween(2000, 30000),
            'indice_utilise' => false,
        ];
    }
}
