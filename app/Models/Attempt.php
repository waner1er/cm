<?php

namespace App\Models;

use App\Exercises\RegistreTypes;
use Database\Factories\AttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Réponse d'un enfant à un exercice, pendant une séance.
 */
#[Fillable(['practice_session_id', 'exercise_id', 'reponse', 'correct', 'score', 'duree_ms', 'indice_utilise'])]
class Attempt extends Model
{
    /** @use HasFactory<AttemptFactory> */
    use HasFactory;

    /**
     * Points d'un exercice entièrement réussi.
     */
    public const POINTS_MAX = 10;

    /**
     * Points retirés quand l'indice a été affiché (jamais en dessous de zéro).
     */
    public const COUT_INDICE = 3;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reponse' => 'array',
            'correct' => 'boolean',
            'score' => 'float',
            'duree_ms' => 'integer',
            'indice_utilise' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<PracticeSession, $this>
     */
    public function practiceSession(): BelongsTo
    {
        return $this->belongsTo(PracticeSession::class);
    }

    /**
     * @return BelongsTo<Exercise, $this>
     */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /**
     * Dessin libre de la tentative (correction par le parent).
     *
     * @return HasOne<Drawing, $this>
     */
    public function drawing(): HasOne
    {
        return $this->hasOne(Drawing::class);
    }

    /**
     * Tentatives déjà corrigées : un dessin libre attend son parent (`correct` à null) et ne compte pas encore.
     *
     * @param  Builder<Attempt>  $query
     */
    protected function scopeCorrigees(Builder $query): void
    {
        $query->whereNotNull('correct');
    }

    public function estEnAttente(): bool
    {
        return $this->correct === null;
    }

    /**
     * Réponse de l'enfant en clair, mise en forme par le type de l'exercice.
     */
    public function reponseLisible(): string
    {
        $registre = app(RegistreTypes::class);

        if (! $registre->existe($this->exercise->type)) {
            return '—';
        }

        return $registre->get($this->exercise->type)->reponseLisible($this->exercise->payload, $this->reponse ?? []);
    }

    /**
     * Points gagnés : proportionnels au score, moins le coût de l'indice.
     */
    public function points(): int
    {
        $points = (int) round($this->score * self::POINTS_MAX);

        return max(0, $points - ($this->indice_utilise ? self::COUT_INDICE : 0));
    }
}
