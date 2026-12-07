<?php

namespace App\Exercises;

/**
 * Calculs de géométrie plane sur quadrillage, pour corriger les tracés de l'enfant.
 *
 * Unité : le carreau. Axe des y vers le bas, comme à l'écran. Un point est un tableau [x, y].
 * Les tracés sont aimantés sur les nœuds du quadrillage : les tolérances servent surtout aux cercles
 * et aux calculs en virgule flottante.
 */
class Geometrie
{
    /**
     * Tolérance de longueur, en carreaux.
     */
    public const EPSILON = 0.05;

    /**
     * Tolérance d'angle, en degrés.
     */
    public const EPSILON_ANGLE = 2.0;

    /**
     * @param  array{0: float|int, 1: float|int}  $p
     * @param  array{0: float|int, 1: float|int}  $q
     */
    public static function distance(array $p, array $q): float
    {
        return hypot($q[0] - $p[0], $q[1] - $p[1]);
    }

    /**
     * @param  array{0: float|int, 1: float|int}  $p
     * @param  array{0: float|int, 1: float|int}  $q
     */
    public static function memePoint(array $p, array $q): bool
    {
        return self::distance($p, $q) <= self::EPSILON;
    }

    /**
     * Angle géométrique (0 à 180°) entre les demi-droites [sommet p) et [sommet q).
     *
     * @param  array{0: float|int, 1: float|int}  $sommet
     * @param  array{0: float|int, 1: float|int}  $p
     * @param  array{0: float|int, 1: float|int}  $q
     */
    public static function angle(array $sommet, array $p, array $q): float
    {
        $u = [$p[0] - $sommet[0], $p[1] - $sommet[1]];
        $v = [$q[0] - $sommet[0], $q[1] - $sommet[1]];
        $normes = hypot(...$u) * hypot(...$v);

        if ($normes == 0.0) {
            return 0.0;
        }

        return rad2deg(acos(max(-1.0, min(1.0, ($u[0] * $v[0] + $u[1] * $v[1]) / $normes))));
    }

    /**
     * Angle (0 à 90°) entre deux directions, données chacune par deux points.
     *
     * @param  array{0: array, 1: array}  $d1
     * @param  array{0: array, 1: array}  $d2
     */
    public static function angleEntreDirections(array $d1, array $d2): float
    {
        $angle = self::angle([0, 0], [$d1[1][0] - $d1[0][0], $d1[1][1] - $d1[0][1]], [$d2[1][0] - $d2[0][0], $d2[1][1] - $d2[0][1]]);

        return min($angle, 180 - $angle);
    }

    /**
     * @param  array{0: array, 1: array}  $d1
     * @param  array{0: array, 1: array}  $d2
     */
    public static function perpendiculaires(array $d1, array $d2): bool
    {
        return abs(self::angleEntreDirections($d1, $d2) - 90) <= self::EPSILON_ANGLE;
    }

    /**
     * @param  array{0: array, 1: array}  $d1
     * @param  array{0: array, 1: array}  $d2
     */
    public static function paralleles(array $d1, array $d2): bool
    {
        return self::angleEntreDirections($d1, $d2) <= self::EPSILON_ANGLE;
    }

    /**
     * Distance d'un point à la droite (ab).
     *
     * @param  array{0: float|int, 1: float|int}  $p
     * @param  array{0: float|int, 1: float|int}  $a
     * @param  array{0: float|int, 1: float|int}  $b
     */
    public static function distanceADroite(array $p, array $a, array $b): float
    {
        $longueur = self::distance($a, $b);

        if ($longueur == 0.0) {
            return self::distance($p, $a);
        }

        return abs(($b[0] - $a[0]) * ($a[1] - $p[1]) - ($a[0] - $p[0]) * ($b[1] - $a[1])) / $longueur;
    }

    /**
     * Distance d'un point au segment [ab].
     *
     * @param  array{0: float|int, 1: float|int}  $p
     * @param  array{0: float|int, 1: float|int}  $a
     * @param  array{0: float|int, 1: float|int}  $b
     */
    public static function distanceASegment(array $p, array $a, array $b): float
    {
        $dx = $b[0] - $a[0];
        $dy = $b[1] - $a[1];
        $carre = $dx * $dx + $dy * $dy;

        if ($carre == 0.0) {
            return self::distance($p, $a);
        }

        $t = max(0.0, min(1.0, (($p[0] - $a[0]) * $dx + ($p[1] - $a[1]) * $dy) / $carre));

        return self::distance($p, [$a[0] + $t * $dx, $a[1] + $t * $dy]);
    }

    /**
     * Symétrique d'un point par rapport à la droite (ab).
     *
     * @param  array{0: float|int, 1: float|int}  $p
     * @param  array{0: float|int, 1: float|int}  $a
     * @param  array{0: float|int, 1: float|int}  $b
     * @return array{0: float, 1: float}
     */
    public static function symetrique(array $p, array $a, array $b): array
    {
        $dx = $b[0] - $a[0];
        $dy = $b[1] - $a[1];
        $t = (($p[0] - $a[0]) * $dx + ($p[1] - $a[1]) * $dy) / ($dx * $dx + $dy * $dy);
        $projete = [$a[0] + $t * $dx, $a[1] + $t * $dy];

        return [round(2 * $projete[0] - $p[0], 6), round(2 * $projete[1] - $p[1], 6)];
    }

    /**
     * Deux segments identiques, dans un sens ou dans l'autre.
     *
     * @param  array{0: array, 1: array}  $s
     * @param  array{0: array, 1: array}  $t
     */
    public static function memeSegment(array $s, array $t): bool
    {
        return (self::memePoint($s[0], $t[0]) && self::memePoint($s[1], $t[1]))
            || (self::memePoint($s[0], $t[1]) && self::memePoint($s[1], $t[0]));
    }

    /**
     * Segments tracés par l'enfant, sans doublon et avec les morceaux alignés bout à bout réunis :
     * un côté tracé en deux fois compte comme un seul côté.
     *
     * @param  list<array<string, mixed>>  $objets
     * @return list<array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}>
     */
    public static function segments(array $objets): array
    {
        $segments = [];

        foreach ($objets as $objet) {
            if (($objet['type'] ?? null) === 'segment' && ! self::memePoint($objet['a'], $objet['b'])) {
                $segments[] = [self::point($objet['a']), self::point($objet['b'])];
            }
        }

        do {
            $fusion = false;

            foreach ($segments as $i => $s) {
                foreach ($segments as $j => $t) {
                    if ($j <= $i || ! self::alignesEtJointifs($s, $t)) {
                        continue;
                    }

                    $segments[$i] = self::reunion($s, $t);
                    unset($segments[$j]);
                    $segments = array_values($segments);
                    $fusion = true;

                    continue 3;
                }
            }
        } while ($fusion);

        return $segments;
    }

    /**
     * Polygones fermés à `n` sommets formés par les segments, sommets dans l'ordre :
     * en partant du sommet le plus haut (puis le plus à gauche), dans le sens des aiguilles d'une montre.
     *
     * @param  list<array{0: array, 1: array}>  $segments
     * @return list<list<array{0: float, 1: float}>>
     */
    public static function polygones(array $segments, int $n): array
    {
        $noeuds = [];
        $voisins = [];

        foreach ($segments as [$a, $b]) {
            $cleA = self::cle($a);
            $cleB = self::cle($b);
            $noeuds[$cleA] = $a;
            $noeuds[$cleB] = $b;
            $voisins[$cleA][$cleB] = true;
            $voisins[$cleB][$cleA] = true;
        }

        $cles = array_keys($noeuds);
        sort($cles);
        $polygones = [];

        foreach ($cles as $depart) {
            $chemins = [[$depart]];

            while ($chemins !== []) {
                $chemin = array_pop($chemins);
                $dernier = end($chemin);

                foreach (array_keys($voisins[$dernier] ?? []) as $suivant) {
                    if ($suivant === $depart && count($chemin) === $n) {
                        $sommets = self::ordonner(array_map(fn (string $cle): array => $noeuds[$cle], $chemin));

                        if (self::estSimple($sommets)) {
                            $polygones[self::signature($sommets)] = $sommets;
                        }
                    } elseif (count($chemin) < $n && $suivant > $depart && ! in_array($suivant, $chemin, true)) {
                        $chemins[] = [...$chemin, $suivant];
                    }
                }
            }
        }

        return array_values($polygones);
    }

    /**
     * Sommets remis dans l'ordre de lecture : départ en haut à gauche, sens des aiguilles d'une montre.
     *
     * @param  list<array{0: float, 1: float}>  $sommets
     * @return list<array{0: float, 1: float}>
     */
    public static function ordonner(array $sommets): array
    {
        $aire = 0.0;

        foreach ($sommets as $i => $p) {
            $q = $sommets[($i + 1) % count($sommets)];
            $aire += $p[0] * $q[1] - $q[0] * $p[1];
        }

        if ($aire < 0) {
            $sommets = array_reverse($sommets);
        }

        $premier = 0;

        foreach ($sommets as $i => $p) {
            $meilleur = $sommets[$premier];

            if ($p[1] < $meilleur[1] - self::EPSILON || (abs($p[1] - $meilleur[1]) <= self::EPSILON && $p[0] < $meilleur[0])) {
                $premier = $i;
            }
        }

        return [...array_slice($sommets, $premier), ...array_slice($sommets, 0, $premier)];
    }

    /**
     * Côtés d'un polygone, dans l'ordre des sommets.
     *
     * @param  list<array{0: float, 1: float}>  $sommets
     * @return list<array{0: array, 1: array}>
     */
    public static function cotes(array $sommets): array
    {
        return array_map(fn (int $i): array => [$sommets[$i], $sommets[($i + 1) % count($sommets)]], array_keys($sommets));
    }

    /**
     * Lettre du sommet de rang `i` (A, B, C…).
     */
    public static function lettre(int $rang): string
    {
        return chr(ord('A') + $rang);
    }

    /**
     * Longueur écrite pour l'enfant : « 4 carreaux », « 1 carreau », « environ 5,7 carreaux ».
     */
    public static function ecrireLongueur(float $longueur): string
    {
        $arrondi = round($longueur);

        if (abs($longueur - $arrondi) <= self::EPSILON) {
            return (int) $arrondi.' carreau'.($arrondi > 1 ? 'x' : '');
        }

        return 'environ '.str_replace('.', ',', (string) round($longueur, 1)).' carreaux';
    }

    /**
     * @param  array<int|string, mixed>  $p
     * @return array{0: float, 1: float}
     */
    public static function point(array $p): array
    {
        return [(float) $p[0], (float) $p[1]];
    }

    /**
     * @param  array{0: array, 1: array}  $s
     * @param  array{0: array, 1: array}  $t
     */
    private static function alignesEtJointifs(array $s, array $t): bool
    {
        if (self::distanceADroite($t[0], ...$s) > self::EPSILON || self::distanceADroite($t[1], ...$s) > self::EPSILON) {
            return false;
        }

        return self::distanceASegment($t[0], ...$s) <= self::EPSILON || self::distanceASegment($t[1], ...$s) <= self::EPSILON
            || self::distanceASegment($s[0], ...$t) <= self::EPSILON;
    }

    /**
     * Plus long segment couvrant deux segments alignés.
     *
     * @param  array{0: array, 1: array}  $s
     * @param  array{0: array, 1: array}  $t
     * @return array{0: array, 1: array}
     */
    private static function reunion(array $s, array $t): array
    {
        $points = [$s[0], $s[1], $t[0], $t[1]];
        $meilleur = [$s[0], $s[1]];

        foreach ($points as $p) {
            foreach ($points as $q) {
                if (self::distance($p, $q) > self::distance(...$meilleur)) {
                    $meilleur = [$p, $q];
                }
            }
        }

        return $meilleur;
    }

    /**
     * @param  array{0: float, 1: float}  $p
     */
    private static function cle(array $p): string
    {
        return sprintf('%08.2f;%08.2f', $p[0], $p[1]);
    }

    /**
     * @param  list<array{0: float, 1: float}>  $sommets
     */
    private static function signature(array $sommets): string
    {
        return implode('|', array_map(self::cle(...), $sommets));
    }

    /**
     * Polygone non aplati, dont les côtés ne se croisent pas.
     *
     * @param  list<array{0: float, 1: float}>  $sommets
     */
    private static function estSimple(array $sommets): bool
    {
        $cotes = self::cotes($sommets);
        $n = count($cotes);

        foreach ($sommets as $i => $sommet) {
            $precedent = $sommets[($i - 1 + $n) % $n];
            $suivant = $sommets[($i + 1) % $n];

            if (self::angle($sommet, $precedent, $suivant) >= 180 - self::EPSILON_ANGLE) {
                return false;
            }
        }

        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 2; $j < $n; $j++) {
                if (($j + 1) % $n !== $i && self::seCroisent($cotes[$i], $cotes[$j])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * @param  array{0: array, 1: array}  $s
     * @param  array{0: array, 1: array}  $t
     */
    private static function seCroisent(array $s, array $t): bool
    {
        $orientation = fn (array $p, array $q, array $r): float => ($q[0] - $p[0]) * ($r[1] - $p[1]) - ($q[1] - $p[1]) * ($r[0] - $p[0]);

        return $orientation($s[0], $s[1], $t[0]) * $orientation($s[0], $s[1], $t[1]) < 0
            && $orientation($t[0], $t[1], $s[0]) * $orientation($t[0], $t[1], $s[1]) < 0;
    }
}
