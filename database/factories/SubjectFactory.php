<?php

namespace Database\Factories;

use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subject>
 */
class SubjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nom = fake()->unique()->words(2, true);

        return [
            'slug' => str($nom)->slug()->toString(),
            'nom' => ucfirst($nom),
            'couleur' => fake()->randomElement(Subject::COULEURS),
            'icone' => '📘',
            'ordre' => fake()->numberBetween(1, 10),
        ];
    }
}
