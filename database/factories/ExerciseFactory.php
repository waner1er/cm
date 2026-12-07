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

    public function classement(): static
    {
        return $this->state([
            'type' => 'classement',
            'payload' => ['consigne' => 'Range chaque mot selon sa nature.', 'elements' => ['chat', 'courir', 'table', 'manger'], 'categories' => ['Noms', 'Verbes']],
            'solution' => ['affectation' => [0, 1, 0, 1]],
        ]);
    }

    public function classementOrdre(): static
    {
        return $this->state([
            'type' => 'classement',
            'payload' => ['consigne' => 'Range les nombres du plus petit au plus grand.', 'elements' => ['1 099', '1 909', '9 011'], 'debut' => 'le plus petit', 'fin' => 'le plus grand'],
            'solution' => ['ordre' => [0, 1, 2]],
        ]);
    }

    public function appariement(): static
    {
        return $this->state([
            'type' => 'appariement',
            'payload' => ['consigne' => 'Relie chaque mot anglais à sa traduction.', 'gauche' => ['dog', 'cat'], 'droite' => ['chat', 'chien', 'oiseau']],
            'solution' => ['paires' => [1, 0]],
        ]);
    }

    public function droiteGraduee(): static
    {
        return $this->state([
            'type' => 'droite_graduee',
            'payload' => ['consigne' => 'Place le nombre 3/4 sur la droite.', 'min' => 0, 'max' => 2, 'pas' => 0.25, 'etiquettes' => [0, 1, 2]],
            'solution' => ['valeur' => 0.75, 'texte' => '3/4'],
        ]);
    }

    /**
     * Droite graduée en frise chronologique, avec deux périodes.
     */
    public function frise(): static
    {
        return $this->state([
            'type' => 'droite_graduee',
            'payload' => [
                'consigne' => 'Place 1492 sur la frise.', 'min' => 400, 'max' => 1800, 'pas' => 100, 'precision' => 1, 'etiquettes' => [400, 1000, 1800],
                'periodes' => [['nom' => 'Moyen Âge', 'debut' => 476, 'fin' => 1492], ['nom' => 'Temps modernes', 'debut' => 1492, 'fin' => 1789]],
            ],
            'solution' => ['valeur' => 1492],
        ]);
    }

    public function calculPose(): static
    {
        return $this->state([
            'type' => 'calcul_pose',
            'payload' => ['operation' => 'addition', 'operandes' => ['1 234', '567']],
            'solution' => ['resultat' => '1 801'],
        ]);
    }

    public function conjugaisonTableau(): static
    {
        return $this->state([
            'type' => 'conjugaison_tableau',
            'payload' => ['verbe' => 'être', 'temps' => 'présent', 'personnes' => ['je', 'nous']],
            'solution' => ['formes' => [['suis'], ['sommes']]],
        ]);
    }

    public function ecoute(): static
    {
        return $this->state([
            'type' => 'ecoute',
            'payload' => ['texte' => 'Blue', 'langue' => 'en-GB', 'question' => 'Quelle couleur as-tu entendue ?', 'choix' => ['rouge', 'bleu', 'vert']],
            'solution' => ['index' => 1],
        ]);
    }

    public function lectureComprehension(): static
    {
        return $this->state([
            'type' => 'lecture_comprehension',
            'payload' => [
                'titre' => 'Le renard',
                'texte' => 'Le renard entra sans bruit dans le poulailler.',
                'questions' => [
                    ['type' => 'qcm', 'question' => 'Qui entre ?', 'choix' => ['le loup', 'le renard']],
                    ['type' => 'saisie_courte', 'question' => 'Où entre-t-il ?'],
                ],
            ],
            'solution' => ['questions' => [['index' => 1], ['reponses' => ['dans le poulailler', 'le poulailler', 'poulailler']]]],
        ]);
    }

    public function geometrieGuidee(): static
    {
        $carre = [[[1, 1], [4, 1]], [[4, 1], [4, 4]], [[4, 4], [1, 4]], [[1, 4], [1, 1]]];

        return $this->state([
            'type' => 'geometrie_guidee',
            'payload' => ['consigne' => 'Trace un carré de 3 carreaux de côté.', 'grille' => ['largeur' => 8, 'hauteur' => 6], 'outils' => ['segment', 'regle', 'equerre']],
            'solution' => [
                'contraintes' => [['type' => 'polygone', 'sommets' => 4, 'cotes_egaux' => true, 'angles_droits' => 'tous', 'longueurs' => [3, 3, 3, 3]]],
                'exemple' => array_map(fn (array $s): array => ['type' => 'segment', 'a' => $s[0], 'b' => $s[1]], $carre),
            ],
        ]);
    }

    /**
     * Dessin libre corrigé par le parent, avec sa grille de critères.
     */
    public function dessinLibre(): static
    {
        return $this->state([
            'type' => 'dessin_libre',
            'payload' => [
                'consigne' => 'Dessine une plante et légende ses parties.',
                'criteres' => ['La plante a des racines, une tige et des feuilles.', 'Les parties sont légendées.'],
            ],
            'solution' => [],
        ]);
    }

    /**
     * Poser 3 étiquettes sur le planisphère des continents.
     */
    public function carteZones(): static
    {
        return $this->state([
            'type' => 'carte_zones',
            'payload' => [
                'consigne' => 'Place les continents sur la carte.',
                'carte' => 'monde-continents',
                'mode' => 'etiquettes',
                'etiquettes' => ['Afrique', 'Asie', 'Europe'],
            ],
            'solution' => ['zones' => ['afrique', 'asie', 'europe']],
        ]);
    }
}
