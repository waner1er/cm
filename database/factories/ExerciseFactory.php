<?php

namespace Database\Factories;

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Models\Exercise;
use App\Models\Notion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exercise>
 */
class ExerciseFactory extends Factory
{
    /**
     * QCM de multiplication valide par défaut.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $a = fake()->numberBetween(2, 9);
        $b = fake()->numberBetween(2, 9);

        return [
            'notion_id' => Notion::factory(),
            'type' => 'qcm',
            'difficulte' => 1,
            'payload' => ['question' => "Combien font {$a} × {$b} ?", 'choix' => [(string) ($a * $b), (string) ($a * $b + 1), (string) ($a * $b - 1)]],
            'solution' => ['index' => 0],
            'explication' => "{$a} × {$b} = ".($a * $b).'.',
            'indice' => "Pense à la table de {$a}.",
            'statut' => StatutExercice::Valide,
            'source' => SourceExercice::Manuel,
        ];
    }

    public function brouillon(): static
    {
        return $this->state(['statut' => StatutExercice::Brouillon]);
    }

    public function vraiFaux(bool $valeur = true): static
    {
        return $this->state([
            'type' => 'vrai_faux',
            'payload' => ['affirmation' => 'Le Soleil est une étoile.'],
            'solution' => ['valeur' => $valeur],
        ]);
    }

    public function saisieCourte(string $reponse = '300'): static
    {
        return $this->state([
            'type' => 'saisie_courte',
            'payload' => ['question' => '3 m = … cm', 'unite' => 'cm'],
            'solution' => ['reponses' => [$reponse]],
        ]);
    }

    public function texteATrous(): static
    {
        return $this->state([
            'type' => 'texte_a_trous',
            'payload' => ['consigne' => 'Conjugue au présent.', 'texte' => 'Nous ___ à la plage.', 'choix' => [['allons', 'allez', 'vont']]],
            'solution' => ['trous' => [['allons']]],
        ]);
    }
}
