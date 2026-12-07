<?php

namespace App\Exercises;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\Types\Appariement;
use App\Exercises\Types\CalculPose;
use App\Exercises\Types\CarteZones;
use App\Exercises\Types\Classement;
use App\Exercises\Types\ConjugaisonTableau;
use App\Exercises\Types\DessinLibre;
use App\Exercises\Types\DroiteGraduee;
use App\Exercises\Types\Ecoute;
use App\Exercises\Types\GeometrieGuidee;
use App\Exercises\Types\LectureComprehension;
use App\Exercises\Types\Qcm;
use App\Exercises\Types\SaisieCourte;
use App\Exercises\Types\SchemaALegender;
use App\Exercises\Types\TexteATrous;
use App\Exercises\Types\VraiFaux;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * Types d'exercices disponibles, indexés par slug.
 */
class RegistreTypes
{
    /**
     * @var list<class-string<ExerciseType>>
     */
    public const TYPES = [
        Qcm::class,
        VraiFaux::class,
        SaisieCourte::class,
        TexteATrous::class,
        Classement::class,
        Appariement::class,
        DroiteGraduee::class,
        CalculPose::class,
        ConjugaisonTableau::class,
        Ecoute::class,
        LectureComprehension::class,
        GeometrieGuidee::class,
        CarteZones::class,
        SchemaALegender::class,
        DessinLibre::class,
    ];

    /**
     * @var array<string, ExerciseType>
     */
    private array $instances = [];

    public function __construct()
    {
        foreach (self::TYPES as $classe) {
            $this->instances[$classe::slug()] = new $classe;
        }
    }

    public function existe(string $slug): bool
    {
        return isset($this->instances[$slug]);
    }

    public function get(string $slug): ExerciseType
    {
        return $this->instances[$slug] ?? throw new InvalidArgumentException("Type d'exercice inconnu : {$slug}");
    }

    /**
     * @return array<string, string> slug => libellé, pour les listes déroulantes.
     */
    public function options(): array
    {
        return array_map(fn (ExerciseType $type): string => $type::libelle(), $this->instances);
    }

    /**
     * Valide le contenu d'un exercice contre le schéma de son type.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @return list<string> Messages d'erreur (vide si valide).
     */
    public function valider(string $slug, array $payload, array $solution): array
    {
        if (! $this->existe($slug)) {
            return ["Type d'exercice inconnu : {$slug}"];
        }

        $type = $this->get($slug);
        $validateur = Validator::make(['payload' => $payload, 'solution' => $solution], $type->rules());

        if ($validateur->fails()) {
            return $validateur->errors()->all();
        }

        return [
            ...$type->coherence($payload, $solution),
            ...VerificateurCalcul::erreurs($slug, $payload, $solution),
        ];
    }
}
