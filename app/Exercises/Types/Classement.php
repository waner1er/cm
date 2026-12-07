<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;

/**
 * Éléments à glisser : soit dans des catégories (natures de mots, tri d'aliments),
 * soit dans le bon ordre (chronologie, du plus petit au plus grand).
 *
 * payload : { consigne, elements: [string, …], categories?: [string, …], debut?, fin? }
 *   (`debut` / `fin` : libellés des deux bouts de la liste en mode ordre, ex. « le plus ancien »)
 * solution : mode catégories { affectation: [index de catégorie de chaque élément] }
 *            mode ordre      { ordre: [index des éléments dans le bon ordre] }
 * réponse : { categories: { n° de catégorie: [index d'éléments] } } ou { ordre: [index d'éléments] }
 */
class Classement implements ExerciseType
{
    public static function slug(): string
    {
        return 'classement';
    }

    public static function libelle(): string
    {
        return 'Classement (glisser-déposer)';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function parCategories(array $payload): bool
    {
        return ! empty($payload['categories']);
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.elements' => ['required', 'array', 'min:2', 'max:12'],
            'payload.elements.*' => ['required', 'string', 'max:80', 'distinct'],
            'payload.categories' => ['sometimes', 'array', 'min:2', 'max:4'],
            'payload.categories.*' => ['required', 'string', 'max:60', 'distinct'],
            'payload.debut' => ['nullable', 'string', 'max:40'],
            'payload.fin' => ['nullable', 'string', 'max:40'],
            'solution.affectation' => ['required_with:payload.categories', 'array'],
            'solution.affectation.*' => ['integer', 'min:0'],
            'solution.ordre' => ['required_without:payload.categories', 'array'],
            'solution.ordre.*' => ['integer', 'min:0'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $nombre = count($payload['elements']);

        if (self::parCategories($payload)) {
            $affectation = $solution['affectation'];

            if (count($affectation) !== $nombre) {
                return ["L'affectation doit donner une catégorie pour chacun des {$nombre} éléments."];
            }

            $horsListe = array_filter($affectation, fn (mixed $categorie): bool => ! array_key_exists((int) $categorie, $payload['categories']));

            return $horsListe === [] ? [] : ["L'affectation désigne une catégorie qui n'existe pas."];
        }

        $ordre = array_map(intval(...), $solution['ordre']);
        $attendu = range(0, $nombre - 1);
        $trie = $ordre;
        sort($trie);

        return $trie === $attendu ? [] : ["L'ordre doit citer chaque élément une seule fois (0 à ".($nombre - 1).').'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        return self::parCategories($payload)
            ? $this->corrigerCategories($payload, $solution, $answer)
            : $this->corrigerOrdre($payload, $solution, $answer);
    }

    /**
     * Un point par élément rangé dans la bonne catégorie.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @param  array<string, mixed>  $answer
     */
    private function corrigerCategories(array $payload, array $solution, array $answer): GradeResult
    {
        $placement = self::placement($answer);
        $erreurs = [];

        foreach ($solution['affectation'] as $element => $categorie) {
            if (($placement[$element] ?? null) !== (int) $categorie) {
                $erreurs[] = '« '.$payload['elements'][$element].' » va dans « '.$payload['categories'][$categorie].' »';
            }
        }

        $total = count($payload['elements']);
        $justes = $total - count($erreurs);

        if ($erreurs === []) {
            return GradeResult::juste();
        }

        return GradeResult::partiel($justes / $total, "{$justes} sur {$total}. ".ucfirst(implode(' ; ', $erreurs)).'.');
    }

    /**
     * Score partiel : la plus longue suite d'éléments déjà dans le bon ordre les uns par rapport aux autres.
     * Un seul élément déplacé coûte peu ; une liste dans le désordre rapporte peu.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @param  array<string, mixed>  $answer
     */
    private function corrigerOrdre(array $payload, array $solution, array $answer): GradeResult
    {
        $ordre = array_map(intval(...), $solution['ordre']);
        $donne = array_map(intval(...), array_values($answer['ordre'] ?? []));
        $bonOrdre = implode(' → ', array_map(fn (int $element): string => $payload['elements'][$element], $ordre));

        if ($donne === $ordre) {
            return GradeResult::juste();
        }

        $rang = array_flip($ordre);
        $rangs = array_values(array_filter(array_map(fn (int $element): ?int => $rang[$element] ?? null, $donne), is_int(...)));
        $total = count($ordre);
        $score = $total > 1 ? max(0, self::plusLongueSuiteCroissante($rangs) - 1) / ($total - 1) : 0.0;

        return GradeResult::partiel($score, "Le bon ordre : {$bonOrdre}.");
    }

    /**
     * @param  list<int>  $valeurs
     */
    private static function plusLongueSuiteCroissante(array $valeurs): int
    {
        $fins = [];

        foreach ($valeurs as $valeur) {
            $bas = 0;
            $haut = count($fins);

            while ($bas < $haut) {
                $milieu = intdiv($bas + $haut, 2);
                $fins[$milieu] < $valeur ? $bas = $milieu + 1 : $haut = $milieu;
            }

            $fins[$bas] = $valeur;
        }

        return count($fins);
    }

    /**
     * Catégorie choisie pour chaque élément (index d'élément => index de catégorie).
     *
     * @param  array<string, mixed>  $answer
     * @return array<int, int>
     */
    public static function placement(array $answer): array
    {
        $placement = [];

        foreach ($answer['categories'] ?? [] as $categorie => $elements) {
            foreach ((array) $elements as $element) {
                $placement[(int) $element] = (int) $categorie;
            }
        }

        return $placement;
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $attendus = range(0, count($payload['elements']) - 1);

        if (self::parCategories($payload)) {
            $places = [];

            foreach ($answer['categories'] ?? [] as $categorie => $elements) {
                if (! array_key_exists((int) $categorie, $payload['categories'])) {
                    return false;
                }

                array_push($places, ...array_map(intval(...), (array) $elements));
            }

            sort($places);

            return $places === $attendus;
        }

        $donne = array_map(intval(...), array_values($answer['ordre'] ?? []));
        sort($donne);

        return $donne === $attendus;
    }

    public function reglesReponse(): array
    {
        return [
            'ordre' => ['nullable', 'array', 'max:12'],
            'ordre.*' => ['integer', 'min:0'],
            'categories' => ['nullable', 'array', 'max:4'],
            'categories.*' => ['nullable', 'array', 'max:12'],
            'categories.*.*' => ['integer', 'min:0'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $nom = fn (mixed $element): string => $payload['elements'][(int) $element] ?? '?';

        if (self::parCategories($payload)) {
            $groupes = [];

            foreach ($answer['categories'] ?? [] as $categorie => $elements) {
                if ((array) $elements !== []) {
                    $groupes[] = ($payload['categories'][$categorie] ?? '?').' : '.implode(', ', array_map($nom, (array) $elements));
                }
            }

            return $groupes === [] ? '—' : implode(' · ', $groupes);
        }

        return empty($answer['ordre']) ? '—' : implode(' → ', array_map($nom, $answer['ordre']));
    }

    public function component(): string
    {
        return 'exercices.classement';
    }
}
