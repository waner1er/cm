<?php

namespace App\Models;

use App\Exercises\RegistreGenerateurs;
use Database\Factories\PracticeSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Séance d'entraînement d'un enfant : une liste ordonnée d'exercices tirée au lancement.
 * (Table `practice_sessions` : `sessions` est déjà la table des sessions HTTP de Laravel.)
 */
#[Fillable(['child_id', 'subject_id', 'notion_id', 'mode', 'exercices', 'debut', 'fin', 'score'])]
class PracticeSession extends Model
{
    /** @use HasFactory<PracticeSessionFactory> */
    use HasFactory;

    /**
     * Nombre d'exercices d'une séance (§8.3 du plan).
     */
    public const TAILLE = 10;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exercices' => 'array',
            'debut' => 'datetime',
            'fin' => 'datetime',
            'score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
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
     * Ouvre une séance d'entraînement libre sur une notion : jusqu'à TAILLE exercices validés, tirés au hasard.
     * Une notion qui a un générateur procédural prend au plus la moitié de ses exercices rédigés,
     * et le générateur complète la séance. Renvoie null s'il n'y a aucun exercice à proposer.
     */
    public static function demarrer(Child $enfant, Notion $notion): ?self
    {
        $generateurs = app(RegistreGenerateurs::class);
        $avecGenerateur = $generateurs->pour($notion->slug) !== null;

        $exercices = $notion->exercises()->valides()->rediges()
            ->inRandomOrder()
            ->limit($avecGenerateur ? intdiv(self::TAILLE, 2) : self::TAILLE)
            ->pluck('id');

        if ($avecGenerateur) {
            $exercices = $exercices
                ->merge($generateurs->generer($notion, self::TAILLE - $exercices->count())->modelKeys())
                ->shuffle();
        }

        if ($exercices->isEmpty()) {
            return null;
        }

        return $enfant->practiceSessions()->create([
            'subject_id' => $notion->domain->subject_id,
            'notion_id' => $notion->id,
            'mode' => 'libre',
            'exercices' => $exercices->all(),
            'debut' => now(),
        ]);
    }

    /**
     * Clôt la séance : score moyen des tentatives.
     */
    public function terminer(): void
    {
        $this->update([
            'fin' => now(),
            'score' => round((float) $this->attempts()->avg('score'), 3),
        ]);
    }

    public function points(): int
    {
        return $this->attempts->sum(fn (Attempt $tentative): int => $tentative->points());
    }

    public function estTerminee(): bool
    {
        return $this->fin !== null;
    }
}
