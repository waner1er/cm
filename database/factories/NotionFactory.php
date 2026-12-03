<?php

namespace Database\Factories;

use App\Models\Domain;
use App\Models\Notion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notion>
 */
class NotionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $titre = fake()->unique()->words(3, true);

        return [
            'domain_id' => Domain::factory(),
            'slug' => str($titre)->slug()->toString(),
            'titre' => ucfirst($titre),
            'objectifs' => [fake()->sentence()],
            'periode' => fake()->randomElement(Notion::PERIODES),
            'types_exercices' => ['qcm'],
            'ordre' => fake()->numberBetween(1, 10),
        ];
    }
}
