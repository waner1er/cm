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
 * - `ordre` : [{ consigne, elements (dans le bon ordre), entier?, debut?, fin?, explication? }] → `classement` à ranger ;
 *   sans `entier`, quelques éléments sont pris (dans leur ordre) selon la difficulté, avec `entier` (phrase en vrac) tous
 * - `categories` : [{ consigne, categories: { nom: [éléments…], … }, explication? }] → `classement` par catégories
 * - `langue: en` (en tête du fichier) : les paires servent aussi à « écoute et attrape » → `ecoute` (le mot de gauche,
 *   ou de droite avec `ecoute_a_droite: true`, est lu par la voix du navigateur ; l'enfant touche sa traduction)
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
     * Sections qu'on peut tirer, et leurs entrées (« ecoute » est déduite des paires d'un réservoir en anglais).
     *
     * @return array<string, list<mixed>>
     */
    private function sections(): array
    {
        $sections = array_intersect_key($this->reservoir, array_flip(['bulles', 'paires', 'lettres', 'vrai_faux', 'ordre', 'categories', 'ecoute']));

        if (isset($this->reservoir['langue']) && ! isset($sections['ecoute'])) {
            $sections['ecoute'] = array_values(array_filter($this->reservoir['paires'] ?? [], fn (array $entree): bool => count($entree['paires']) >= 3));

            // `ecoute_a_droite` : le mot à lire est à droite de la paire (« lundi ↔ Monday »).
            if (! empty($this->reservoir['ecoute_a_droite'])) {
                $sections['ecoute'] = array_map(
                    fn (array $entree): array => [...$entree, 'paires' => array_map(fn (array $paire): array => [$paire[1], $paire[0]], $entree['paires'])],
                    $sections['ecoute'],
                );
            }
        }

        return array_filter($sections);
    }

    /**
     * Le même réservoir réduit à une section, pour un jeu à une seule mécanique (null si la section manque).
     * Les paires ne donnent plus que des memory : les questions sont retirées, et les listes trop courtes écartées.
     */
    public function seulement(string $section): ?self
    {
        $entrees = $this->sections()[$section] ?? [];

        if ($section === 'paires') {
            $entrees = array_values(array_map(
                fn (array $entree): array => array_diff_key($entree, ['question' => true]),
                array_filter($entrees, fn (array $entree): bool => count($this->cartesCourtes($entree['paires'])) >= 3),
            ));
        }

        return $entrees === [] ? null : new self($this->notion, [$section => $entrees, ...($section === 'ecoute' ? ['langue' => $this->reservoir['langue']] : [])]);
    }

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $sortes = [];
        $sections = $this->sections();

        foreach ($sections as $section => $entrees) {
            foreach (array_keys($entrees) as $rang) {
                $sortes[] = [$section, $rang];
            }
        }

        [$section, $rang] = $sortes[$hasard->getInt(0, count($sortes) - 1)];
        $entree = $sections[$section][$rang];

        return match ($section) {
            'bulles' => $this->bulles($entree, $difficulte, $hasard),
            'paires' => isset($entree['question']) && ($hasard->getInt(0, 2) === 0 || count($this->cartesCourtes($entree['paires'])) < 3)
                ? $this->qcm($entree, $difficulte, $hasard)
                : $this->memory($entree, $difficulte, $hasard),
            'lettres' => $this->lettres($entree, $difficulte, $hasard),
            'ordre' => $this->ordre($entree, $difficulte, $hasard),
            'categories' => $this->categories($entree, $difficulte, $hasard),
            'ecoute' => $this->ecoute($entree, $difficulte, $hasard),
            default => $this->vraiFaux($sections['vrai_faux'], $difficulte, $hasard),
        };
    }

    /**
     * Éléments à remettre dans l'ordre : toute la liste (`entier`), ou 3, 4 ou 5 éléments pris dans leur ordre.
     *
     * @param  array<string, mixed>  $entree
     */
    private function ordre(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $elements = array_map(strval(...), $entree['elements']);

        if (empty($entree['entier'])) {
            $rangs = $hasard->pickArrayKeys($elements, min(count($elements), 2 + $difficulte));
            sort($rangs);
            $elements = array_values(array_intersect_key($elements, array_flip($rangs)));
        }

        return new ExerciceGenere(
            'classement',
            $difficulte,
            ['consigne' => $entree['consigne'], 'elements' => $elements, ...array_intersect_key($entree, ['debut' => true, 'fin' => true])],
            ['ordre' => array_keys($elements)],
            $entree['explication'] ?? 'Le bon ordre : '.rtrim(implode(' → ', $elements), '.').'.',
        );
    }

    /**
     * Éléments à ranger dans 2 à 4 catégories : 6, 8 ou 10 éléments répartis entre les catégories.
     *
     * @param  array<string, mixed>  $entree
     */
    private function categories(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $noms = array_map(strval(...), array_keys($entree['categories']));
        $parCategorie = max(1, intdiv(4 + 2 * $difficulte, count($noms)));
        $tires = [];

        foreach (array_values($entree['categories']) as $categorie => $elements) {
            foreach ($this->piocher($hasard, array_map(strval(...), $elements), $parCategorie) as $element) {
                $tires[$element] = $categorie;
            }
        }

        $elements = $hasard->shuffleArray(array_map(strval(...), array_keys($tires)));

        return new ExerciceGenere(
            'classement',
            $difficulte,
            ['consigne' => $entree['consigne'], 'elements' => $elements, 'categories' => $noms],
            ['affectation' => array_map(fn (string $element): int => $tires[$element], $elements)],
            $entree['explication'] ?? rtrim(implode(' ; ', array_map(
                fn (string $nom, int $categorie): string => $nom.' : '.implode(', ', array_keys(array_filter($tires, fn (int $rang): bool => $rang === $categorie))),
                $noms,
                array_keys($noms),
            )), '.').'.',
        );
    }

    /**
     * Écoute et attrape : le mot (à gauche de la paire) est lu, l'enfant touche sa traduction parmi 3 (4 au niveau 3).
     *
     * @param  array<string, mixed>  $entree
     */
    private function ecoute(array $entree, int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        $paires = array_map(fn (array $paire): array => array_map(strval(...), $paire), $this->piocher($hasard, $entree['paires'], $difficulte === 3 ? 4 : 3));
        $choix = $hasard->shuffleArray(array_column($paires, 1));

        return new ExerciceGenere(
            'ecoute',
            $difficulte,
            [
                'consigne' => 'Écoute le mot et touche sa traduction.',
                'texte' => $paires[0][0],
                'langue' => $this->reservoir['langue'] === 'en' ? 'en-GB' : (string) $this->reservoir['langue'],
                'choix' => $choix,
            ],
            ['index' => array_search($paires[0][1], $choix, true)],
            "« {$paires[0][0]} » veut dire « {$paires[0][1]} ».",
        );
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

        return new ExerciceGenere(
            'lettres',
            $difficulte,
            ['consigne' => str_replace('{indice}', $indice, $entree['consigne']), 'lettres' => mb_str_split($mot)],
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
