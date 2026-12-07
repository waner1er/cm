<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\Normaliseur;

/**
 * Opération posée en colonnes : l'enfant remplit le résultat (et les produits partiels d'une
 * multiplication à plusieurs chiffres) case par case. La disposition et les chiffres attendus sont
 * calculés en PHP à partir des opérandes : un lot dont la solution est fausse est refusé.
 *
 * payload : { consigne?, operation: "addition" | "soustraction" | "multiplication", operandes: [string, string],
 *             virgule_a_placer?: bool (multiplication d'un décimal : l'enfant place lui-même la virgule) }
 * solution : { resultat: string } (écrit à la française, vérifié par le calcul)
 * réponse : { resultat: { n° de colonne: chiffre }, produits: { n° de ligne: { n° de colonne: chiffre } }, virgule?: n° de colonne }
 *   Les colonnes sont numérotées de gauche à droite ; `virgule` = colonne suivie de la virgule.
 */
class CalculPose implements ExerciseType
{
    public const OPERATIONS = ['addition' => '+', 'soustraction' => '−', 'multiplication' => '×'];

    private const NOMBRE = '/^\d{1,3}([ \x{00A0}\x{202F}]?\d{3})*(,\d+)?$/u';

    public static function slug(): string
    {
        return 'calcul_pose';
    }

    public static function libelle(): string
    {
        return 'Opération posée';
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['nullable', 'string', 'max:300'],
            'payload.operation' => ['required', 'in:'.implode(',', array_keys(self::OPERATIONS))],
            'payload.operandes' => ['required', 'array', 'size:2'],
            'payload.operandes.*' => ['required', 'string', 'max:15', 'regex:'.self::NOMBRE],
            'payload.virgule_a_placer' => ['sometimes', 'boolean'],
            'solution.resultat' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @return array{chiffres: string, decimales: int}
     */
    private static function lire(string $nombre): array
    {
        $nombre = preg_replace('/[ \x{00A0}\x{202F}]/u', '', $nombre) ?? $nombre;
        [$entiere, $decimale] = array_pad(explode(',', $nombre), 2, '');

        $decimales = strlen($decimale);

        return ['chiffres' => str_pad(ltrim($entiere.$decimale, '0'), $decimales + 1, '0', STR_PAD_LEFT), 'decimales' => $decimales];
    }

    /**
     * Disposition de l'opération posée : une grille de `largeur` colonnes, de gauche à droite.
     * Chaque ligne donne ses chiffres (null = case vide) et la colonne suivie d'une virgule.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     largeur: int,
     *     signe: string,
     *     operandes: list<array{cases: list<?string>, virgule: ?int}>,
     *     produits: list<array{cases: list<?string>, decalage: int}>,
     *     resultat: array{cases: list<?string>, virgule: ?int},
     *     valeur: string,
     * }
     */
    public static function disposition(array $payload): array
    {
        [$a, $b] = array_map(self::lire(...), $payload['operandes']);

        if ($payload['operation'] === 'multiplication') {
            return self::dispositionMultiplication($a, $b);
        }

        $decimales = max($a['decimales'], $b['decimales']);
        $mantisse = fn (array $nombre): int => (int) $nombre['chiffres'] * 10 ** ($decimales - $nombre['decimales']);
        $valeur = $payload['operation'] === 'addition' ? $mantisse($a) + $mantisse($b) : $mantisse($a) - $mantisse($b);
        $resultat = str_pad((string) abs($valeur), $decimales + 1, '0', STR_PAD_LEFT);

        $largeurOperandes = max(array_map(fn (array $nombre): int => strlen($nombre['chiffres']) + $decimales - $nombre['decimales'], [$a, $b]));
        $largeur = max($largeurOperandes + ($payload['operation'] === 'addition' ? 1 : 0), strlen($resultat));
        $virgule = $decimales > 0 ? $largeur - $decimales - 1 : null;

        $ligne = fn (array $nombre): array => [
            'cases' => self::aligner($nombre['chiffres'], $largeur, $decimales - $nombre['decimales']),
            'virgule' => $nombre['decimales'] > 0 ? $virgule : null,
        ];

        return [
            'largeur' => $largeur,
            'signe' => self::OPERATIONS[$payload['operation']],
            'operandes' => [$ligne($a), $ligne($b)],
            'produits' => [],
            'resultat' => ['cases' => self::aligner($resultat, $largeur), 'virgule' => $virgule],
            'valeur' => ($valeur < 0 ? '-' : '').self::avecVirgule($resultat, $decimales),
        ];
    }

    /**
     * Multiplication d'un nombre (éventuellement décimal) par un entier, tout aligné à droite.
     *
     * @param  array{chiffres: string, decimales: int}  $a
     * @param  array{chiffres: string, decimales: int}  $b
     * @return array{largeur: int, signe: string, operandes: list<array{cases: list<?string>, virgule: ?int}>, produits: list<array{cases: list<?string>, decalage: int}>, resultat: array{cases: list<?string>, virgule: ?int}, valeur: string}
     */
    private static function dispositionMultiplication(array $a, array $b): array
    {
        $decimales = $a['decimales'];
        $produit = (string) ((int) $a['chiffres'] * (int) $b['chiffres']);
        $resultat = str_pad($produit, $decimales + 1, '0', STR_PAD_LEFT);
        $largeur = max(strlen($a['chiffres']) + strlen($b['chiffres']), strlen($resultat), strlen($b['chiffres']) + 1);
        $virgule = $decimales > 0 ? $largeur - $decimales - 1 : null;

        $produits = [];

        if (strlen($b['chiffres']) > 1) {
            foreach (array_reverse(str_split($b['chiffres'])) as $rang => $chiffre) {
                $produits[] = [
                    'cases' => self::aligner(((int) $a['chiffres'] * (int) $chiffre).str_repeat('0', $rang), $largeur),
                    'decalage' => $rang,
                ];
            }
        }

        return [
            'largeur' => $largeur,
            'signe' => self::OPERATIONS['multiplication'],
            'operandes' => [
                ['cases' => self::aligner($a['chiffres'], $largeur), 'virgule' => $virgule],
                ['cases' => self::aligner($b['chiffres'], $largeur), 'virgule' => null],
            ],
            'produits' => $produits,
            'resultat' => ['cases' => self::aligner($resultat, $largeur), 'virgule' => $virgule],
            'valeur' => self::avecVirgule($resultat, $decimales),
        ];
    }

    /**
     * Chiffres alignés à droite sur `largeur` colonnes, avec `blancs` cases vides à droite.
     *
     * @return list<?string>
     */
    private static function aligner(string $chiffres, int $largeur, int $blancs = 0): array
    {
        $cases = [...str_split($chiffres), ...array_fill(0, $blancs, null)];

        return [...array_fill(0, max(0, $largeur - count($cases)), null), ...$cases];
    }

    private static function avecVirgule(string $chiffres, int $decimales): string
    {
        return $decimales === 0 ? $chiffres : substr($chiffres, 0, -$decimales).','.substr($chiffres, -$decimales);
    }

    public function coherence(array $payload, array $solution): array
    {
        [$a, $b] = array_map(self::lire(...), $payload['operandes']);
        $erreurs = [];

        if ($payload['operation'] === 'multiplication') {
            if ($b['decimales'] > 0) {
                $erreurs[] = 'En multiplication, le second nombre doit être entier.';
            }

            if (strlen($b['chiffres']) > 1 && str_contains($b['chiffres'], '0')) {
                $erreurs[] = 'Un multiplicateur à plusieurs chiffres ne doit pas contenir de 0 (ligne vide dans la multiplication posée).';
            }

            if (! empty($payload['virgule_a_placer']) && $a['decimales'] === 0) {
                $erreurs[] = 'Il n’y a pas de virgule à placer : le premier nombre est entier.';
            }
        }

        if ($payload['operation'] === 'soustraction' && self::valeur($a) < self::valeur($b)) {
            $erreurs[] = 'Le premier nombre doit être le plus grand dans une soustraction.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $valeur = self::disposition($payload)['valeur'];

        return Normaliseur::correspond($solution['resultat'], [$valeur])
            ? []
            : ["Calcul : le résultat est {$valeur}, pas {$solution['resultat']}."];
    }

    /**
     * @param  array{chiffres: string, decimales: int}  $nombre
     */
    private static function valeur(array $nombre): float
    {
        return (int) $nombre['chiffres'] / 10 ** $nombre['decimales'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $disposition = self::disposition($payload);
        $justes = 0;
        $total = 0;

        $comparer = function (array $attendues, array $donnees) use (&$justes, &$total): void {
            foreach ($attendues as $colonne => $attendue) {
                $donnee = trim((string) ($donnees[$colonne] ?? ''));

                if ($attendue === null && $donnee === '') {
                    continue;
                }

                $total++;
                $justes += $donnee === $attendue ? 1 : 0;
            }
        };

        $comparer($disposition['resultat']['cases'], (array) ($answer['resultat'] ?? []));

        foreach ($disposition['produits'] as $ligne => $produit) {
            $cases = $produit['cases'];

            for ($decalage = 0; $decalage < $produit['decalage']; $decalage++) {
                $cases[count($cases) - 1 - $decalage] = null;
            }

            $comparer($cases, (array) ($answer['produits'][$ligne] ?? []));
        }

        if (! empty($payload['virgule_a_placer'])) {
            $total++;
            $donnee = $answer['virgule'] ?? null;
            $justes += $donnee !== null && (int) $donnee === $disposition['resultat']['virgule'] ? 1 : 0;
        }

        $operation = implode(' '.$disposition['signe'].' ', $payload['operandes']).' = '.$solution['resultat'];

        if ($justes === $total) {
            return GradeResult::juste();
        }

        return GradeResult::partiel($justes / $total, "{$justes} case(s) juste(s) sur {$total}. {$operation}.");
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return collect((array) ($answer['resultat'] ?? []))->contains(fn (mixed $chiffre): bool => trim((string) $chiffre) !== '');
    }

    public function reglesReponse(): array
    {
        return [
            'resultat' => ['nullable', 'array', 'max:15'],
            'resultat.*' => ['nullable', 'string', 'max:1'],
            'produits' => ['nullable', 'array', 'max:4'],
            'produits.*' => ['nullable', 'array', 'max:15'],
            'produits.*.*' => ['nullable', 'string', 'max:1'],
            'virgule' => ['nullable', 'integer', 'min:0', 'max:15'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $disposition = self::disposition($payload);
        $virgule = empty($payload['virgule_a_placer']) ? $disposition['resultat']['virgule'] : ($answer['virgule'] ?? null);
        $chiffres = '';

        for ($colonne = 0; $colonne < $disposition['largeur']; $colonne++) {
            $chiffres .= trim((string) ($answer['resultat'][$colonne] ?? ''));

            if ($virgule !== null && (int) $virgule === $colonne && $colonne < $disposition['largeur'] - 1) {
                $chiffres .= ',';
            }
        }

        return $chiffres === '' ? '—' : implode(' '.self::OPERATIONS[$payload['operation']].' ', $payload['operandes']).' = '.$chiffres;
    }

    public function component(): string
    {
        return 'exercices.calcul-pose';
    }
}
