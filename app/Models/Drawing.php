<?php

namespace App\Models;

use App\Exercises\StatutDessin;
use App\Progression\SuiviProgression;
use Database\Factories\DrawingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Dessin libre envoyé par un enfant (PNG sur le disque privé `local`), corrigé par son parent
 * avec la grille de critères de l'exercice. Il ne compte dans la progression qu'une fois corrigé.
 */
#[Fillable(['attempt_id', 'chemin_png', 'statut', 'criteres', 'note_parent', 'commentaire_parent', 'corrige_le'])]
class Drawing extends Model
{
    /** @use HasFactory<DrawingFactory> */
    use HasFactory;

    /**
     * Note du parent, en étoiles.
     */
    public const NOTE_MAX = 3;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'statut' => StatutDessin::class,
            'criteres' => 'array',
            'note_parent' => 'integer',
            'corrige_le' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Attempt, $this>
     */
    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }

    /**
     * @param  Builder<Drawing>  $query
     */
    protected function scopeEnAttente(Builder $query): void
    {
        $query->where('statut', StatutDessin::EnAttente);
    }

    /**
     * Dessins des enfants d'un parent.
     *
     * @param  Builder<Drawing>  $query
     */
    protected function scopePourParent(Builder $query, User $parent): void
    {
        $query->whereHas('attempt.practiceSession.child', fn (Builder $enfants) => $enfants->where('user_id', $parent->id));
    }

    /**
     * Dessins d'un enfant.
     *
     * @param  Builder<Drawing>  $query
     */
    protected function scopePourEnfant(Builder $query, Child $enfant): void
    {
        $query->whereHas('attempt.practiceSession', fn (Builder $seances) => $seances->where('child_id', $enfant->id));
    }

    public function enfant(): Child
    {
        return $this->attempt->practiceSession->child;
    }

    /**
     * Range le PNG d'une tentative de dessin libre et ouvre sa correction.
     */
    public static function enregistrer(Attempt $tentative, string $png): self
    {
        $chemin = "drawings/{$tentative->practiceSession->child_id}/{$tentative->id}.png";
        Storage::disk('local')->put($chemin, $png);

        return self::query()->create([
            'attempt_id' => $tentative->id,
            'chemin_png' => $chemin,
            'statut' => StatutDessin::EnAttente,
        ]);
    }

    /**
     * Correction du parent : le score de la tentative est la part des critères cochés,
     * puis la maîtrise de la notion et le score de la séance sont recalculés.
     *
     * @param  list<int>  $criteres  rangs des critères remplis
     */
    public function corriger(array $criteres, ?int $note, ?string $commentaire): void
    {
        $total = max(1, count($this->attempt->exercise->payload['criteres'] ?? []));
        $remplis = array_values(array_unique(array_filter(array_map(intval(...), $criteres), fn (int $rang): bool => $rang >= 0 && $rang < $total)));
        sort($remplis);
        $score = round(count($remplis) / $total, 3);

        DB::transaction(function () use ($remplis, $note, $commentaire, $score): void {
            $this->update([
                'statut' => StatutDessin::Corrige,
                'criteres' => $remplis,
                'note_parent' => $note === null ? null : max(1, min(self::NOTE_MAX, $note)),
                'commentaire_parent' => filled($commentaire) ? $commentaire : null,
                'corrige_le' => now(),
            ]);

            $tentative = $this->attempt;
            $tentative->update(['score' => $score, 'correct' => $score >= 1.0]);

            $seance = $tentative->practiceSession;

            if ($seance->estTerminee()) {
                $seance->update(['score' => round((float) $seance->attempts()->corrigees()->avg('score'), 3)]);
            }

            app(SuiviProgression::class)->recalculerNotion($seance->child_id, $tentative->exercise->notion_id);
        });
    }

    /**
     * Le PNG, lu sur le disque privé.
     */
    public function contenu(): ?string
    {
        return Storage::disk('local')->get($this->chemin_png);
    }
}
