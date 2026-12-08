<?php

namespace App\Models;

use App\Exercises\RegistreGenerateurs;
use App\Exercises\RegistreTypes;
use App\Jeux\Catalogue;
use App\Jeux\Jeu;
use App\Jeux\Palmares;
use App\Progression\SuiviProgression;
use App\Support\Univers;
use Database\Factories\PracticeSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Séance d'entraînement d'un enfant : une liste ordonnée d'exercices tirée au lancement.
 * (Table `practice_sessions` : `sessions` est déjà la table des sessions HTTP de Laravel.)
 */
#[Fillable(['child_id', 'subject_id', 'notion_id', 'mode', 'jeu', 'niveau', 'exercices', 'debut', 'fin', 'score'])]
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
            'niveau' => 'integer',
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
     * Ouvre une séance d'entraînement libre sur une notion, à la difficulté du palier de l'enfant.
     * Renvoie null s'il n'y a aucun exercice à proposer.
     */
    public static function demarrer(Child $enfant, Notion $notion): ?self
    {
        $exercices = self::tirerExercices($notion, self::TAILLE, $enfant->palier($notion)->difficulte());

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
     * Ouvre une partie d'un jeu du catalogue au niveau choisi. Renvoie null si le jeu n'existe pas,
     * si le niveau n'est pas encore ouvert pour l'enfant, ou s'il n'y a rien à tirer.
     */
    public static function demarrerJeu(Child $enfant, string $slug, int $niveau): ?self
    {
        $catalogue = app(Catalogue::class);
        $jeu = $catalogue->trouver($slug);

        if ($jeu === null || $niveau < 1 || $niveau > Catalogue::NIVEAUX || ! Palmares::pour($enfant)->niveauOuvert($slug, $niveau)) {
            return null;
        }

        $exercices = $catalogue->tirer($jeu, $niveau);

        if ($exercices->isEmpty()) {
            return null;
        }

        return $enfant->practiceSessions()->create([
            'subject_id' => Subject::query()->where('slug', $jeu->matiere)->value('id'),
            'mode' => 'jeu',
            'jeu' => $jeu->slug,
            'niveau' => $niveau,
            'exercices' => $exercices->all(),
            'debut' => now(),
        ]);
    }

    /**
     * Le jeu du catalogue de cette partie (null pour une séance d'entraînement ou un jeu retiré du catalogue).
     */
    public function jeuDuCatalogue(): ?Jeu
    {
        return $this->jeu === null ? null : app(Catalogue::class)->trouver($this->jeu);
    }

    /**
     * Titre de la séance pour l'enfant : séance du jour, jeu et niveau, ou notion travaillée.
     */
    public function intitule(Univers $univers): string
    {
        return match ($this->mode) {
            'mission' => $univers->mot('seance_du_jour'),
            'jeu' => ($this->jeuDuCatalogue()?->titre ?? 'Jeu').' · niveau '.$this->niveau,
            default => $this->notion?->titre ?? $this->subject?->nom ?? '',
        };
    }

    /**
     * Secondes accordées pour chaque manche (null : pas de chrono).
     */
    public function chrono(): ?int
    {
        return $this->jeuDuCatalogue()?->chrono((int) $this->niveau);
    }

    /**
     * Ids d'exercices validés d'une notion pour une séance : autant de jeux à manipuler que de questionnaires
     * (voir `RegistreTypes::QUESTIONNAIRES`), en mêlant exercices rédigés (d'abord ceux de la difficulté visée)
     * et tirages des générateurs de la notion. Un réservoir relu fournit en plus des bulles, des memory et des
     * lettres en vrac, des listes à ranger ou à trier, des mots à écouter. Si un côté manque, l'autre complète la séance.
     *
     * @return Collection<int, int>
     */
    public static function tirerExercices(Notion $notion, int $nombre, int $difficulte): Collection
    {
        $registre = app(RegistreGenerateurs::class);

        $rediges = $notion->exercises()->valides()->rediges()
            // Écart sans soustraction : `difficulte` est non signée sous MySQL (difficulte - 2 y déborde).
            ->orderByRaw('case when difficulte >= ? then difficulte - ? else ? - difficulte end', [$difficulte, $difficulte, $difficulte])
            ->inRandomOrder()
            ->limit($nombre * 3)
            ->get(['id', 'type']);

        $generes = collect();

        if ($registre->generateurs($notion->slug) !== []) {
            // Le double du nécessaire : une notion peut avoir plusieurs générateurs de questionnaires pour un seul de jeux.
            $generes = $registre->generer($notion, $nombre * 2, difficulte: $difficulte)->toBase();
            $jeux = array_values(array_filter(array_map(
                fn (string $section) => $registre->reservoir($notion->slug)?->seulement($section),
                ['bulles', 'paires', 'lettres', 'ordre', 'categories', 'ecoute'],
            )));
            $generes = $generes->merge($registre->genererAvec($jeux, intdiv($nombre + 1, 2), $difficulte)->all())->unique('id');
        }

        [$jeuxRediges, $questionsRedigees] = $rediges->toBase()->partition(fn (Exercise $exercice): bool => ! RegistreTypes::estUnQuestionnaire($exercice->type));
        [$jeuxGeneres, $questionsGenerees] = $generes->partition(fn (Exercise $exercice): bool => ! RegistreTypes::estUnQuestionnaire($exercice->type));

        $jeux = self::alterner($jeuxGeneres->shuffle(), $jeuxRediges);
        $questions = self::alterner($questionsGenerees->shuffle(), $questionsRedigees);

        $choisis = $jeux->take(intdiv($nombre + 1, 2));
        $choisis = $choisis->merge($questions->take($nombre - $choisis->count()));
        $choisis = $choisis->merge($jeux->concat($questions)->diff($choisis)->take($nombre - $choisis->count()));

        return $choisis->pluck('id')->shuffle()->values();
    }

    /**
     * Un exercice de chaque liste à tour de rôle (tirage puis rédigé…), puis le reste de la plus longue.
     *
     * @param  Collection<int, Exercise>  $premiers
     * @param  Collection<int, Exercise>  $seconds
     * @return Collection<int, Exercise>
     */
    private static function alterner(Collection $premiers, Collection $seconds): Collection
    {
        $premiers = $premiers->values();
        $seconds = $seconds->values();

        return collect(range(0, max($premiers->count(), $seconds->count()) - 1))
            ->flatMap(fn (int $rang): array => array_filter([$premiers->get($rang), $seconds->get($rang)]))
            ->values();
    }

    /**
     * Clôt la séance (score moyen des tentatives corrigées) et met à jour la maîtrise des notions travaillées.
     */
    public function terminer(): void
    {
        if ($this->estTerminee()) {
            return;
        }

        $this->update([
            'fin' => now(),
            'score' => round((float) $this->attempts()->corrigees()->avg('score'), 3),
        ]);

        app(SuiviProgression::class)->enregistrerSeance($this);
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
