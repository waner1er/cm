<?php

namespace App\Models;

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Exercises\Types\CalculPose;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Exercice d'une notion. `payload` (ce que voit l'enfant) et `solution` suivent le schéma de son type.
 */
#[Fillable(['ref', 'notion_id', 'type', 'difficulte', 'payload', 'solution', 'explication', 'indice', 'statut', 'motif_rejet', 'source', 'synchronise_le'])]
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'solution' => 'array',
            'difficulte' => 'integer',
            'statut' => StatutExercice::class,
            'source' => SourceExercice::class,
            'synchronise_le' => 'datetime',
        ];
    }

    /**
     * Un exercice créé sans référence (saisie dans l'admin) reçoit la suivante de sa notion.
     */
    protected static function booted(): void
    {
        static::creating(function (Exercise $exercice): void {
            if (blank($exercice->ref)) {
                $exercice->ref = self::prochaineRef($exercice->notion()->firstOrFail());
            }
        });
    }

    /**
     * Référence suivante d'une notion : `{slug}-{nn}`, après le plus grand numéro existant.
     */
    public static function prochaineRef(Notion $notion): string
    {
        $prefixe = $notion->slug.'-';

        $dernier = $notion->exercises()
            ->pluck('ref')
            ->filter(fn (?string $ref): bool => $ref !== null && preg_match('/^'.preg_quote($prefixe, '/').'\d+$/', $ref) === 1)
            ->map(fn (string $ref): int => (int) substr($ref, strlen($prefixe)))
            ->max() ?? 0;

        return $prefixe.str_pad((string) ($dernier + 1), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Modifié (dans l'admin) depuis le dernier import ou export : un import ne doit pas l'écraser.
     */
    public function modifieDepuisSynchronisation(): bool
    {
        return $this->synchronise_le === null || $this->updated_at?->gt($this->synchronise_le);
    }

    /**
     * @param  Builder<Exercise>  $query
     */
    #[Scope]
    protected function valides(Builder $query): void
    {
        $query->where('statut', StatutExercice::Valide);
    }

    /**
     * Exercices rédigés (lots ou admin), sans ceux des générateurs procéduraux.
     *
     * @param  Builder<Exercise>  $query
     */
    #[Scope]
    protected function rediges(Builder $query): void
    {
        $query->where('source', '!=', SourceExercice::Generateur);
    }

    /**
     * @return BelongsTo<Notion, $this>
     */
    public function notion(): BelongsTo
    {
        return $this->belongsTo(Notion::class);
    }

    /**
     * @return HasMany<Attempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    /**
     * Énoncé court, pour les listes (bilan, admin).
     */
    public function enonce(): string
    {
        $payload = $this->payload ?? [];

        return match ($this->type) {
            'lecture_comprehension' => 'Lecture : '.($payload['titre'] ?? Str::limit((string) $payload['texte'], 60)),
            'calcul_pose' => 'Pose et calcule : '.implode(' '.(CalculPose::OPERATIONS[$payload['operation']] ?? '?').' ', $payload['operandes']),
            'conjugaison_tableau' => "Conjugue « {$payload['verbe']} » au {$payload['temps']}",
            default => (string) ($payload['question'] ?? $payload['affirmation'] ?? $payload['consigne'] ?? $payload['texte'] ?? ''),
        };
    }
}
