<?php

namespace App\Models;

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exercice d'une notion. `payload` (ce que voit l'enfant) et `solution` suivent le schéma de son type.
 */
#[Fillable(['notion_id', 'type', 'difficulte', 'payload', 'solution', 'explication', 'indice', 'statut', 'motif_rejet', 'source', 'modele_ia', 'genere_le'])]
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
            'genere_le' => 'datetime',
        ];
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
        return (string) ($this->payload['question'] ?? $this->payload['affirmation'] ?? $this->payload['consigne'] ?? $this->payload['texte'] ?? '');
    }
}
