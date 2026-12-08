<?php

namespace App\Jeux;

use App\Models\Child;
use App\Models\PracticeSession;

/**
 * Meilleurs résultats d'un enfant à chaque jeu et à chaque niveau, tirés de ses parties terminées :
 * record « 7 sur 10 », étoiles, niveaux ouverts (le suivant s'ouvre à 8 sur 10).
 */
final readonly class Palmares
{
    /** Part de manches réussies qui ouvre le niveau suivant. */
    public const SEUIL_NIVEAU_SUIVANT = 0.8;

    /**
     * @param  array<string, array<int, array{justes: int, manches: int}>>  $meilleurs  Par slug de jeu, puis par niveau.
     */
    public function __construct(private array $meilleurs = []) {}

    /**
     * Palmarès de l'enfant, sans compter la partie `sauf` (pour savoir si elle bat le record).
     */
    public static function pour(Child $enfant, ?PracticeSession $sauf = null): self
    {
        $meilleurs = [];

        $parties = $enfant->practiceSessions()
            ->where('mode', 'jeu')
            ->whereNotNull('fin')
            ->when($sauf, fn ($requete) => $requete->whereKeyNot($sauf->getKey()))
            ->withCount(['attempts as justes_count' => fn ($tentatives) => $tentatives->where('correct', true)])
            ->get(['id', 'jeu', 'niveau', 'exercices']);

        foreach ($parties as $partie) {
            $resultat = ['justes' => (int) $partie->justes_count, 'manches' => count($partie->exercices)];
            $actuel = $meilleurs[$partie->jeu][$partie->niveau] ?? null;

            if ($actuel === null || self::part($resultat) > self::part($actuel)) {
                $meilleurs[$partie->jeu][$partie->niveau] = $resultat;
            }
        }

        return new self($meilleurs);
    }

    /**
     * @return array{justes: int, manches: int}|null
     */
    public function meilleur(string $jeu, int $niveau): ?array
    {
        return $this->meilleurs[$jeu][$niveau] ?? null;
    }

    public function etoiles(string $jeu, int $niveau): int
    {
        $meilleur = $this->meilleur($jeu, $niveau);

        return $meilleur === null ? 0 : self::etoilesPour($meilleur['justes'], $meilleur['manches']);
    }

    public function niveauOuvert(string $jeu, int $niveau): bool
    {
        if ($niveau <= 1) {
            return true;
        }

        $precedent = $this->meilleur($jeu, $niveau - 1);

        return $precedent !== null && self::part($precedent) >= self::SEUIL_NIVEAU_SUIVANT;
    }

    /**
     * Une étoile dès la moitié des manches, deux à 8 sur 10, trois sans faute.
     */
    public static function etoilesPour(int $justes, int $manches): int
    {
        $part = self::part(['justes' => $justes, 'manches' => $manches]);

        return match (true) {
            $manches > 0 && $justes >= $manches => 3,
            $part >= self::SEUIL_NIVEAU_SUIVANT => 2,
            $part >= 0.5 => 1,
            default => 0,
        };
    }

    /**
     * @param  array{justes: int, manches: int}  $resultat
     */
    private static function part(array $resultat): float
    {
        return $resultat['manches'] > 0 ? $resultat['justes'] / $resultat['manches'] : 0.0;
    }
}
