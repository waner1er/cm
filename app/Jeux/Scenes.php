<?php

namespace App\Jeux;

use App\Models\Exercise;

/**
 * Scènes de jeu animées (esprit Calcul@TICE, dessins originaux) : elles habillent un exercice d'un type existant
 * sans rien changer à sa réponse ni à sa correction, faite en PHP par le type.
 * - QCM : la fusée vole vers la planète choisie, le voilier vers la bouée, l'oiseau se pose sur le nuage ;
 * - vrai ou faux : le ballon part dans le panier « Vrai » ou « Faux » ;
 * - bulles : le vaisseau tire sur les cibles, la grenouille gobe les mouches ;
 * - réponse courte (un nombre) : un météore descend avec la question, la réponse tapée le fait éclater.
 * Un jeu du catalogue peut imposer sa scène ; sinon elle est tirée parmi celles qui vont à l'exercice.
 */
class Scenes
{
    /** @var array<string, list<string>> Type d'exercice → scènes possibles. */
    public const PAR_TYPE = [
        'qcm' => ['fusee', 'bateau', 'oiseau'],
        'vrai_faux' => ['paniers'],
        'bulles' => ['tir', 'glouton'],
        'saisie_courte' => ['meteores'],
    ];

    /** Longueur maximale d'un texte porté par une cible (bouée, planète, mouche…). */
    private const TEXTE_COURT = 22;

    /** @var array<string, string> */
    private static array $pixels = [];

    /**
     * La scène de cet exercice (null : affichage ordinaire). `graine` rend le tirage stable pendant la séance.
     */
    public static function pour(Exercise $exercice, ?Jeu $jeu = null, int $graine = 0): ?string
    {
        $possibles = self::PAR_TYPE[$exercice->type] ?? [];

        if ($possibles === [] || ! self::vaA($exercice)) {
            return null;
        }

        if ($jeu?->scene !== null) {
            return in_array($jeu->scene, $possibles, true) ? $jeu->scene : null;
        }

        return $possibles[crc32($exercice->id.'-'.$graine) % count($possibles)];
    }

    /**
     * Les textes tiennent-ils sur les cibles de la scène ?
     */
    public static function vaA(Exercise $exercice): bool
    {
        $payload = $exercice->payload;

        return match ($exercice->type) {
            'qcm' => self::courts($payload['choix'] ?? [], 2, 4),
            'bulles' => self::courts($payload['bulles'] ?? [], 3, 10),
            'saisie_courte' => preg_match('/^-?\d[\d  ]{0,7}(?:,\d{1,3})?$/u', (string) ($exercice->solution['reponses'][0] ?? '')) === 1
                && mb_strlen((string) ($payload['question'] ?? '')) <= 70,
            'vrai_faux' => true,
            default => false,
        };
    }

    /**
     * Positions des cibles dans la scène, en pourcentage de sa largeur et de sa hauteur.
     *
     * @return list<array{x: float, y: float}>
     */
    public static function positions(int $nombre, float $haut = 20, float $bas = 52): array
    {
        $parRangee = $nombre <= 4 ? $nombre : (int) ceil($nombre / 2);
        $positions = [];

        for ($index = 0; $index < $nombre; $index++) {
            $rangee = intdiv($index, $parRangee);
            $dansLaRangee = $rangee === 0 ? min($parRangee, $nombre) : $nombre - $parRangee;
            $colonne = $index % $parRangee;
            $decalage = $nombre <= 4 ? ($colonne % 2 === 0 ? 0 : 10) : ($rangee === 1 ? 0 : ($colonne % 2) * 5);

            $positions[] = [
                'x' => round(($colonne + 1) * 100 / ($dansLaRangee + 1), 2),
                'y' => round(($nombre <= 4 ? $haut + 8 : ($rangee === 0 ? $haut : $bas)) + $decalage, 2),
            ];
        }

        return $positions;
    }

    /**
     * Un sprite en pixel art (écrit par outils/pixels/sprites.py dans resources/pixels).
     */
    public static function pixel(string $nom): string
    {
        return self::$pixels[$nom] ??= trim((string) file_get_contents(resource_path("pixels/{$nom}.svg")));
    }

    /**
     * @param  array<int, mixed>  $textes
     */
    private static function courts(array $textes, int $minimum, int $maximum): bool
    {
        return count($textes) >= $minimum && count($textes) <= $maximum
            && array_all($textes, fn (mixed $texte): bool => is_string($texte) && mb_strlen($texte) <= self::TEXTE_COURT);
    }
}
