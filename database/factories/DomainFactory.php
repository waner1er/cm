<?php

namespace Database\Factories;

use App\Models\Domain;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Domain>
 */
class DomainFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nom = fake()->unique()->words(3, true);

        return [
            'subject_id' => Subject::factory(),
            'slug' => str($nom)->slug()->toString(),
            'nom' => ucfirst($nom),
            'ordre' => fake()->numberBetween(1, 10),
        ];
    }
}
