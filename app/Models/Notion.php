<?php

namespace App\Models;

use App\Exercises\RegistreGenerateurs;
use Carbon\CarbonInterface;
use Database\Factories\NotionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Notion du programme CM1 : l'unité à laquelle se rattachent les exercices et la maîtrise.
 */
#[Fillable(['domain_id', 'slug', 'titre', 'objectifs', 'periode', 'types_exercices', 'reference_bo', 'ordre'])]
class Notion extends Model
{
    /** @use HasFactory<NotionFactory> */
    use HasFactory;

    /**
     * Périodes scolaires (P1 = septembre-octobre … P5 = mai-juin).
     *
     * @var list<string>
     */
    public const PERIODES = ['P1', 'P2', 'P3', 'P4', 'P5'];

    /**
     * Types d'exercices prévus aux §5.2 et §6.2 du plan.
     *
     * @var list<string>
     */
    public const TYPES_EXERCICES = [
        'qcm', 'vrai_faux', 'saisie_courte', 'texte_a_trous', 'classement', 'appariement',
        'droite_graduee', 'calcul_pose', 'conjugaison_tableau', 'carte_zones', 'geometrie_guidee',
        'schema_a_legender', 'dessin_libre', 'ecoute', 'lecture_comprehension',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'objectifs' => 'array',
            'types_exercices' => 'array',
        ];
    }

    /**
     * Période scolaire d'une date (juillet et août comptent comme la fin d'année).
     */
    public static function periodeDe(CarbonInterface $date): string
    {
        return match (true) {
            $date->month >= 9 && $date->month <= 10 => 'P1',
            $date->month >= 11 => 'P2',
            $date->month <= 2 => 'P3',
            $date->month <= 4 => 'P4',
            default => 'P5',
        };
    }

    /**
     * Notions sur lesquelles on peut s'entraîner : exercices rédigés validés ou générateur procédural.
     *
     * @param  Builder<Notion>  $query
     */
    #[Scope]
    protected function entrainables(Builder $query): void
    {
        $query->where(fn (Builder $notions) => $notions
            ->whereHas('exercises', fn (Builder $exercices) => $exercices->valides()->rediges())
            ->orWhereIn('slug', app(RegistreGenerateurs::class)->notions()));
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    /**
     * @return HasMany<Exercise, $this>
     */
    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    /**
     * @return HasMany<NotionMastery, $this>
     */
    public function masteries(): HasMany
    {
        return $this->hasMany(NotionMastery::class);
    }
}
