<?php

namespace App\Exercises\Generators;

use Random\Randomizer;
use Symfony\Component\Yaml\Yaml;

/**
 * Générateur qui tire au hasard dans un réservoir relu (`database/reservoirs/{matiere}/{notion}.yaml`) :
 * chaque séance pioche d'autres mots, d'autres paires, d'autres bulles, pour que l'enfant ne s'ennuie pas.
 *
 * Sections possibles du fichier :
 * - `bulles` : [{ consigne, bonnes: [...], pieges: [...], explication? }] → type `bulles`
 * - `paires` : [{ consigne, paires: [[a, b], …], question? }] → `paires` (memory), ou `qcm` si `question`
 *   est donnée (« Quel est le contraire de « {a} » ? », pièges pris parmi les autres paires)
 * - `lettres` : [{ consigne (avec {indice}), mots: [[mot, indice], …] }] → `lettres`
 * - `vrai_faux` : [[affirmation, vrai|faux, explication], …] → `vrai_faux`
 */
class GenerateurReservoir implements Generateur
{
    /**
     * @param  array<string, mixed>  $reservoir
     */
    public function __construct(private string $notion, private array $reservoir) {}

    /**
     * Un générateur par fichier de réservoir.
     *
     * @return list<self>
     */
    public static function charger(?string $dossier): array
    {
        if ($dossier === null || ! is_dir($dossier)) {
            return [];
        }

        $fichiers = glob($dossier.'/*/*.yaml') ?: [];
        sort($fichiers);

        return array_map(
            fn (string $fichier): self => new self(basename($fichier, '.yaml'), (array) Yaml::parseFile($fichier)),
            $fichiers,
        );
    }

    public function notion(): string
    {
        return $this->notion;
    }

    /**
     * @return array<string, mixed>
     */
    public function reservoir(): array
    {
        return $this->reservoir;
    }

    /**
     * Le même réservoir réduit à une section, pour un jeu à une seule mécanique (null si la section manque).
     * Les paires ne donnent plus que des memory : les questions sont retirées, et les listes trop courtes écartées.
     */
    public function seulement(string $section): ?self
    {
        $entrees = $this->reservoir[$section] ?? [];

        if ($section === 'paires') {
            $entrees = array_values(array_map(
                fn (array $entree): array => array_diff_key($entree, ['question' => true]),
                array_filter($entrees, fn (array $entree): bool => count($this->cartesCourtes($entree['paires'])) >= 3),
            ));
        }

        return $entrees === [] ? null : new self($this->notion, [$section => $entrees]);
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $sortes = [];

        foreach (['bulles', 'paires', 'lettres', 'vrai_faux'] as $section) {
            foreach (array_keys($this->reservoir[$section] ?? []) as $rang) {
                $sortes[] = [$section, $rang];
            }
        }

        [$section, $rang] = $sortes[$hasard->getInt(0, count($sortes) - 1)];
        $entree = $this->reservoir[$section][$rang];

        return match ($section) {
            'bulles' => $this->bulles($entree, $difficulte, $hasard),
            'paires' => isset($entree['question']) && ($hasard->getInt(0, 2) === 0 || count($this->cartesCourtes($entree['paires'])) < 3)
                ? $this->qcm($entree, $difficulte, $hasard)
                : $this->memory($entree, $difficulte, $hasard),
            'lettres' => $this->lettres($entree, $difficulte, $hasard),
            default => $this->vraiFaux($this->reservoir['vrai_faux'], $difficulte, $hasard),
        };
    }

    /**
     * @param  array<string, mixed>  $entree
     */
    private function bulles(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $nombre = 2 + $difficulte;
        $bonnes = array_map(strval(...), $this->piocher($hasard, $entree['bonnes'], $nombre));
        $pieges = array_map(strval(...), $this->piocher($hasard, $entree['pieges'], $nombre));
        $bulles = $hasard->shuffleArray([...$bonnes, ...$pieges]);

        return new ExerciceGenere(
            'bulles',
            $difficulte,
            ['consigne' => $entree['consigne'], 'bulles' => $bulles],
            ['bonnes' => array_values(array_keys(array_intersect($bulles, $bonnes)))],
            $entree['explication'] ?? 'Les bonnes bulles : '.implode(', ', $bonnes).'.',
        );
    }

    /**
     * @param  array<string, mixed>  $entree
     */
    private function memory(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $paires = array_map(fn (array $paire): array => array_map(strval(...), $paire), $this->piocher($hasard, $this->cartesCourtes($entree['paires']), 3 + $difficulte));

        return new ExerciceGenere(
            'paires',
            $difficulte,
            ['consigne' => $entree['consigne'], 'paires' => $paires],
            [],
            implode(' ; ', array_map(fn (array $paire): string => "{$paire[0]} ↔ {$paire[1]}", $paires)).'.',
        );
    }

    /**
     * QCM tiré d'une liste de paires : la bonne réponse et deux autres éléments de droite.
     *
     * @param  array<string, mixed>  $entree
     */
    private function qcm(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$paire, $autre, $troisieme] = array_map(fn (array $paire): array => array_map(strval(...), $paire), $this->piocher($hasard, $entree['paires'], 3));
        $choix = $hasard->shuffleArray([$paire[1], $autre[1], $troisieme[1]]);

        return new ExerciceGenere(
            'qcm',
            $difficulte,
            ['question' => str_replace('{a}', $paire[0], $entree['question']), 'choix' => $choix],
            ['index' => array_search($paire[1], $choix, true)],
            "{$paire[0]} ↔ {$paire[1]}.",
        );
    }

    /**
     * @param  array<string, mixed>  $entree
     */
    private function lettres(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        // Mots courts au niveau 1, moyens au niveau 2, longs au niveau 3 (toute la liste si la tranche est vide).
        [$longueurMin, $longueurMax] = [1 => [1, 5], 2 => [4, 7]][$difficulte] ?? [6, 14];
        $mots = array_values(array_filter($entree['mots'], fn (array $mot): bool => mb_strlen((string) $mot[0]) >= $longueurMin && mb_strlen((string) $mot[0]) <= $longueurMax)) ?: $entree['mots'];
        [$mot, $indice] = $mots[$hasard->getInt(0, count($mots) - 1)];
        $lettres = mb_str_split($mot);

        do {
            $melange = $hasard->shuffleArray($lettres);
        } while ($melange === $lettres && count(array_unique($lettres)) > 1);

        return new ExerciceGenere(
            'lettres',
            $difficulte,
            ['consigne' => str_replace('{indice}', $indice, $entree['consigne']), 'lettres' => $melange],
            ['mot' => $mot],
            "Le mot : « {$mot} ».",
        );
    }

    /**
     * @param  list<array{0: string, 1: string, 2?: string}>  $affirmations
     */
    private function vraiFaux(array $affirmations, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        [$affirmation, $valeur] = $affirmations[$hasard->getInt(0, count($affirmations) - 1)];
        $vrai = in_array(mb_strtolower((string) $valeur), ['vrai', 'true', '1'], true) || $valeur === true;

        return new ExerciceGenere(
            'vrai_faux',
            $difficulte,
            ['affirmation' => $affirmation],
            ['valeur' => $vrai],
            $affirmations[array_search($affirmation, array_column($affirmations, 0), true)][2] ?? ($vrai ? 'C’est vrai.' : 'C’est faux.'),
        );
    }

    /**
     * Paires dont les deux textes tiennent sur une carte de memory (40 caractères) ; les autres ne servent qu'aux QCM.
     *
     * @param  list<array{0: mixed, 1: mixed}>  $paires
     * @return list<array{0: mixed, 1: mixed}>
     */
    private function cartesCourtes(array $paires): array
    {
        return array_values(array_filter($paires, fn (array $paire): bool => mb_strlen((string) $paire[0]) <= 40 && mb_strlen((string) $paire[1]) <= 40));
    }

    /**
     * @template T
     *
     * @param  list<T>  $liste
     * @return list<T>
     */
    private function piocher(Randomizer $hasard, array $liste, int $nombre): array
    {
        return array_slice($hasard->shuffleArray(array_values($liste)), 0, min($nombre, count($liste)));
    }
}
