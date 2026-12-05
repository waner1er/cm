<?php

namespace Database\Factories;

use App\Models\Child;
use App\Models\Notion;
use App\Models\NotionMastery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotionMastery>
 */
class NotionMasteryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'child_id' => Child::factory(),
            'notion_id' => Notion::factory(),
            'score' => 50,
            'boite_leitner' => 1,
            'prochaine_revision' => null,
            'derniere_activite' => now(),
        ];
    }

    /**
     * Notion acquise, à réviser à la date donnée.
     */
    public function aReviser(string $date, int $boite = 2): static
    {
        return $this->state(fn (): array => [
            'score' => 85,
            'boite_leitner' => $boite,
            'prochaine_revision' => $date,
        ]);
    }
}
