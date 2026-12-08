<?php

namespace App\Exercises;

/**
 * Exécution des programmes en blocs du type `programmation` : le hamster se déplace sur un quadrillage.
 *
 * Coordonnées en cases, x vers la droite, y vers le bas, (0, 0) en haut à gauche.
 * Un programme est une liste d'instructions `{ bloc }` ; `repeter` porte en plus `fois` et `corps`
 * (une boucle ne contient pas d'autre boucle). Le même algorithme tourne dans le navigateur
 * (`resources/js/programmation.js`) pour l'animation ; la correction ne se fie qu'à celui-ci.
 */
final class Programme
{
    /**
     * Blocs relatifs (le hamster tourne sur lui-même) et absolus (flèches du codage de déplacements).
     */
    public const BLOCS = ['avancer', 'tourner_gauche', 'tourner_droite', 'haut', 'bas', 'gauche', 'droite', 'repeter'];

    public const DIRECTIONS = ['haut', 'droite', 'bas', 'gauche'];

    public const MAX_INSTRUCTIONS = 30;

    public const MAX_CORPS = 12;

    public const MAX_FOIS = 10;

    /**
     * Garde-fou : nombre de pas exécutés au plus.
     */
    private const MAX_PAS = 400;

    private const VECTEURS = [
        'haut' => [0, -1],
        'droite' => [1, 0],
        'bas' => [0, 1],
        'gauche' => [-1, 0],
    ];

    /**
     * Libellé d'un bloc tel qu'il s'affiche dans la palette.
     */
    public static function libelle(string $bloc, ?int $fois = null): string
    {
        return match ($bloc) {
            'avancer' => 'avancer',
            'tourner_gauche' => 'tourner à gauche',
            'tourner_droite' => 'tourner à droite',
            'haut' => 'aller en haut',
            'bas' => 'aller en bas',
            'gauche' => 'aller à gauche',
            'droite' => 'aller à droite',
            'repeter' => 'répéter '.($fois ?? 'n').' fois',
            default => '?',
        };
    }

    public static function symbole(string $bloc): string
    {
        return match ($bloc) {
            'avancer' => '➜',
            'tourner_gauche' => '↺',
            'tourner_droite' => '↻',
            'haut' => '↑',
            'bas' => '↓',
            'gauche' => '←',
            'droite' => '→',
            'repeter' => '⟳',
            default => '',
        };
    }

    /**
     * Garde les instructions bien formées, dans les limites (une boucle vide ou mal formée disparaît).
     *
     * @return list<array{bloc: string, fois?: int, corps?: list<array{bloc: string}>}>
     */
    public static function normaliser(mixed $programme, bool $boucleAutorisee = true): array
    {
        if (! is_array($programme)) {
            return [];
        }

        $normalise = [];

        foreach (array_values($programme) as $instruction) {
            $bloc = is_array($instruction) ? ($instruction['bloc'] ?? null) : null;

            if (! in_array($bloc, self::BLOCS, true)) {
                continue;
            }

            if ($bloc !== 'repeter') {
                $normalise[] = ['bloc' => $bloc];

                continue;
            }

            if (! $boucleAutorisee) {
                continue;
            }

            $fois = filter_var($instruction['fois'] ?? null, FILTER_VALIDATE_INT);
            $corps = self::normaliser($instruction['corps'] ?? [], false);

            if ($fois === false || $fois < 2 || $fois > self::MAX_FOIS || $corps === []) {
                continue;
            }

            $normalise[] = ['bloc' => 'repeter', 'fois' => $fois, 'corps' => array_slice($corps, 0, self::MAX_CORPS)];
        }

        return array_slice($normalise, 0, self::MAX_INSTRUCTIONS);
    }

    /**
     * Nombre de blocs posés (une boucle compte pour un, plus les blocs qu'elle contient).
     *
     * @param  list<array<string, mixed>>  $programme
     */
    public static function compterBlocs(array $programme): int
    {
        return array_sum(array_map(
            fn (array $instruction): int => 1 + count($instruction['corps'] ?? []),
            $programme,
        ));
    }

    /**
     * Blocs utilisés par un programme (pour vérifier qu'ils sont dans la palette).
     *
     * @param  list<array<string, mixed>>  $programme
     * @return list<string>
     */
    public static function blocsUtilises(array $programme): array
    {
        $blocs = [];

        foreach ($programme as $instruction) {
            $blocs[] = $instruction['bloc'];

            foreach ($instruction['corps'] ?? [] as $sous) {
                $blocs[] = $sous['bloc'];
            }
        }

        return array_values(array_unique($blocs));
    }

    /**
     * Exécute un programme depuis le départ du payload.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<array<string, mixed>>  $programme  Déjà normalisé.
     * @return array{trajet: list<array{0: int, 1: int}>, direction: string, bloque: bool, ramassees: list<int>, fin: array{0: int, 1: int}}
     */
    public static function executer(array $payload, array $programme): array
    {
        $grille = $payload['grille'];
        $largeur = (int) $grille['largeur'];
        $hauteur = (int) $grille['hauteur'];
        $murs = array_map(fn (array $case): string => self::cle($case), $grille['murs'] ?? []);
        $graines = array_map(fn (array $case): string => self::cle($case), $grille['graines'] ?? []);

        $x = (int) $payload['depart']['x'];
        $y = (int) $payload['depart']['y'];
        $direction = $payload['depart']['direction'] ?? 'droite';
        $trajet = [[$x, $y]];
        $ramassees = [];
        $bloque = false;
        $pas = 0;

        foreach (self::deplier($programme) as $bloc) {
            if (++$pas > self::MAX_PAS) {
                break;
            }

            if ($bloc === 'tourner_gauche' || $bloc === 'tourner_droite') {
                $direction = self::tourner($direction, $bloc === 'tourner_droite' ? 1 : -1);

                continue;
            }

            if ($bloc !== 'avancer') {
                $direction = $bloc;
            }

            [$dx, $dy] = self::VECTEURS[$direction];
            $suivante = [$x + $dx, $y + $dy];

            if ($suivante[0] < 0 || $suivante[1] < 0 || $suivante[0] >= $largeur || $suivante[1] >= $hauteur || in_array(self::cle($suivante), $murs, true)) {
                $bloque = true;

                break;
            }

            [$x, $y] = $suivante;
            $trajet[] = [$x, $y];
            $graine = array_search(self::cle([$x, $y]), $graines, true);

            if ($graine !== false && ! in_array($graine, $ramassees, true)) {
                $ramassees[] = $graine;
            }
        }

        return ['trajet' => $trajet, 'direction' => $direction, 'bloque' => $bloque, 'ramassees' => $ramassees, 'fin' => [$x, $y]];
    }

    /**
     * Vrai quand l'exécution atteint l'objectif : toutes les graines ramassées, sans se cogner,
     * et arrêt sur l'arrivée s'il y en a une.
     *
     * @param  array<string, mixed>  $payload
     * @param  array{bloque: bool, ramassees: list<int>, fin: array{0: int, 1: int}}  $execution
     */
    public static function reussi(array $payload, array $execution): bool
    {
        $arrivee = $payload['grille']['arrivee'] ?? null;

        return ! $execution['bloque']
            && count($execution['ramassees']) === count($payload['grille']['graines'] ?? [])
            && ($arrivee === null || $execution['fin'] === [(int) $arrivee[0], (int) $arrivee[1]]);
    }

    /**
     * Programme en clair : « avancer, répéter 3 fois [avancer, tourner à droite] ».
     *
     * @param  list<array<string, mixed>>  $programme
     */
    public static function lisible(array $programme): string
    {
        return implode(', ', array_map(
            fn (array $instruction): string => $instruction['bloc'] === 'repeter'
                ? self::libelle('repeter', $instruction['fois']).' ['.self::lisible($instruction['corps']).']'
                : self::libelle($instruction['bloc']),
            $programme,
        ));
    }

    /**
     * Case écrite pour l'enfant : colonnes A, B, C…, lignes 1, 2, 3… (comme une bataille navale).
     *
     * @param  array{0: int, 1: int}  $case
     */
    public static function nomCase(array $case): string
    {
        return chr(65 + (int) $case[0]).((int) $case[1] + 1);
    }

    /**
     * @param  list<array<string, mixed>>  $programme
     * @return list<string>
     */
    private static function deplier(array $programme): array
    {
        $blocs = [];

        foreach ($programme as $instruction) {
            if ($instruction['bloc'] !== 'repeter') {
                $blocs[] = $instruction['bloc'];

                continue;
            }

            for ($tour = 0; $tour < $instruction['fois']; $tour++) {
                foreach ($instruction['corps'] as $sous) {
                    $blocs[] = $sous['bloc'];
                }
            }
        }

        return $blocs;
    }

    private static function tourner(string $direction, int $sens): string
    {
        $index = array_search($direction, self::DIRECTIONS, true);

        return self::DIRECTIONS[($index + $sens + 4) % 4];
    }

    /**
     * @param  array<int, mixed>  $case
     */
    private static function cle(array $case): string
    {
        return ((int) $case[0]).':'.((int) $case[1]);
    }
}
