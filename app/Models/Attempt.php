<?php

namespace App\Models;

use Database\Factories\AttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * Réponse de l'enfant en clair (choix du QCM, Vrai/Faux, texte saisi, trous remplis).
     */
    public function reponseLisible(): string
    {
        $reponse = $this->reponse ?? [];

        return match (true) {
            isset($reponse['index']) => (string) ($this->exercise->payload['choix'][$reponse['index']] ?? '—'),
            array_key_exists('valeur', $reponse) => filter_var($reponse['valeur'], FILTER_VALIDATE_BOOLEAN) ? 'Vrai' : 'Faux',
            isset($reponse['texte']) => (string) $reponse['texte'],
            isset($reponse['trous']) => implode(' · ', array_map(strval(...), $reponse['trous'])),
            default => '—',
        };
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
