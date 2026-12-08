<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use App\Exercises\Programme;
use Illuminate\Validation\Rule;

/**
 * Programmation en blocs, façon Scratch : le hamster se déplace sur un quadrillage (voir `Programme`).
 *
 * Mode `construire` : l'enfant assemble un programme avec les blocs de la palette pour ramasser
 * toutes les graines (et s'arrêter sur l'arrivée s'il y en a une), sans se cogner.
 * Mode `predire` : le programme est donné, l'enfant touche la case où le hamster s'arrête.
 *
 * payload : { consigne, mode, grille: { largeur, hauteur, murs?: [[x, y]…], graines?: [[x, y]…], arrivee?: [x, y] },
 *             depart: { x, y, direction }, blocs?: [bloc…] (construire), max_blocs?: int (construire),
 *             programme?: [instruction…] (predire) }
 * solution : construire { programme: [instruction…] } (un programme qui marche) ; predire { case: [x, y] }
 * réponse : construire { programme: [instruction…] } ; predire { case: [x, y] }
 */
class Programmation implements ExerciseType
{
    public const TAILLE_MAX = 8;

    public static function slug(): string
    {
        return 'programmation';
    }

    public static function libelle(): string
    {
        return 'Programmation en blocs (hamster)';
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function construire(array $payload): bool
    {
        return $payload['mode'] === 'construire';
    }

    /**
     * Blocs proposés dans la palette, dans un ordre stable.
     *
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public static function palette(array $payload): array
    {
        return array_values(array_intersect(Programme::BLOCS, $payload['blocs'] ?? []));
    }

    public function rules(): array
    {
        $case = fn (string $cle): array => [
            $cle => ['array', 'size:2'],
            "{$cle}.*" => ['required', 'integer', 'min:0', 'max:'.(self::TAILLE_MAX - 1)],
        ];

        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.mode' => ['required', Rule::in(['construire', 'predire'])],
            'payload.grille' => ['required', 'array'],
            'payload.grille.largeur' => ['required', 'integer', 'min:2', 'max:'.self::TAILLE_MAX],
            'payload.grille.hauteur' => ['required', 'integer', 'min:2', 'max:'.self::TAILLE_MAX],
            'payload.grille.murs' => ['sometimes', 'array', 'max:40'],
            ...$case('payload.grille.murs.*'),
            'payload.grille.graines' => ['sometimes', 'array', 'max:8'],
            ...$case('payload.grille.graines.*'),
            'payload.grille.arrivee' => ['nullable', 'array', 'size:2'],
            'payload.grille.arrivee.*' => ['required', 'integer', 'min:0', 'max:'.(self::TAILLE_MAX - 1)],
            'payload.depart' => ['required', 'array'],
            'payload.depart.x' => ['required', 'integer', 'min:0', 'max:'.(self::TAILLE_MAX - 1)],
            'payload.depart.y' => ['required', 'integer', 'min:0', 'max:'.(self::TAILLE_MAX - 1)],
            'payload.depart.direction' => ['required', Rule::in(Programme::DIRECTIONS)],
            'payload.blocs' => ['required_if:payload.mode,construire', 'array', 'min:1'],
            'payload.blocs.*' => ['required', 'distinct', Rule::in(Programme::BLOCS)],
            'payload.max_blocs' => ['nullable', 'integer', 'min:1', 'max:'.Programme::MAX_INSTRUCTIONS],
            'payload.programme' => ['required_if:payload.mode,predire', 'array', 'min:1'],
            'solution.programme' => ['required_if:payload.mode,construire', 'array', 'min:1'],
            'solution.case' => ['required_if:payload.mode,predire', 'array', 'size:2'],
            'solution.case.*' => ['integer', 'min:0'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $erreurs = [];
        $grille = $payload['grille'];
        $dedans = fn (array $case): bool => $case[0] < $grille['largeur'] && $case[1] < $grille['hauteur'];
        $depart = [(int) $payload['depart']['x'], (int) $payload['depart']['y']];
        $murs = array_map(fn (array $case): array => array_map(intval(...), $case), $grille['murs'] ?? []);
        $graines = array_map(fn (array $case): array => array_map(intval(...), $case), $grille['graines'] ?? []);
        $arrivee = isset($grille['arrivee']) ? array_map(intval(...), $grille['arrivee']) : null;

        foreach ([...$murs, ...$graines, $depart, ...($arrivee ? [$arrivee] : [])] as $case) {
            if (! $dedans($case)) {
                $erreurs[] = 'La case '.Programme::nomCase($case).' sort du quadrillage.';
            }
        }

        foreach ([$depart, ...$graines, ...($arrivee ? [$arrivee] : [])] as $case) {
            if (in_array($case, $murs, true)) {
                $erreurs[] = 'La case '.Programme::nomCase($case).' est un mur.';
            }
        }

        if (in_array($depart, $graines, true)) {
            $erreurs[] = 'Une graine est posée sur la case de départ.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        return self::construire($payload)
            ? $this->coherenceConstruire($payload, $solution)
            : $this->coherencePredire($payload, $solution);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @return list<string>
     */
    private function coherenceConstruire(array $payload, array $solution): array
    {
        if (empty($payload['grille']['graines']) && empty($payload['grille']['arrivee'])) {
            return ['Il faut au moins une graine ou une arrivée.'];
        }

        $programme = Programme::normaliser($solution['programme']);

        if (count($programme) !== count($solution['programme'])) {
            return ['Le programme de la solution contient un bloc mal formé.'];
        }

        $erreurs = [];
        $horsPalette = array_diff(Programme::blocsUtilises($programme), self::palette($payload));

        if ($horsPalette !== []) {
            $erreurs[] = 'La solution utilise des blocs absents de la palette : '.implode(', ', $horsPalette).'.';
        }

        if (isset($payload['max_blocs']) && Programme::compterBlocs($programme) > $payload['max_blocs']) {
            $erreurs[] = 'La solution dépasse le nombre de blocs autorisé ('.Programme::compterBlocs($programme).' > '.$payload['max_blocs'].').';
        }

        if (! Programme::reussi($payload, Programme::executer($payload, $programme))) {
            $erreurs[] = 'Le programme de la solution ne mène pas le hamster au but.';
        }

        return $erreurs;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @return list<string>
     */
    private function coherencePredire(array $payload, array $solution): array
    {
        $programme = Programme::normaliser($payload['programme']);

        if (count($programme) !== count($payload['programme'])) {
            return ['Le programme à lire contient un bloc mal formé.'];
        }

        $execution = Programme::executer($payload, $programme);

        if ($execution['bloque']) {
            return ['Le programme à lire fait cogner le hamster : choisir un trajet sans obstacle.'];
        }

        $attendue = array_map(intval(...), $solution['case']);

        return $attendue === $execution['fin']
            ? []
            : ['Le hamster s’arrête en '.Programme::nomCase($execution['fin']).', pas en '.Programme::nomCase($attendue).'.'];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        if (! self::construire($payload)) {
            $case = array_map(intval(...), $answer['case'] ?? []);
            $attendue = array_map(intval(...), $solution['case']);

            return $case === $attendue
                ? GradeResult::juste()
                : GradeResult::faux('Le hamster s’arrête en '.Programme::nomCase($attendue).'.');
        }

        $programme = self::programmeDeLaPalette($payload, $answer);
        $execution = Programme::executer($payload, $programme);
        $nombre = Programme::compterBlocs($programme);

        if (Programme::reussi($payload, $execution)) {
            $maximum = $payload['max_blocs'] ?? null;

            return $maximum !== null && $nombre > $maximum
                ? GradeResult::partiel(0.5, "Le hamster y arrive, mais avec {$nombre} blocs : on peut le faire en {$maximum} blocs au plus. Pense au bloc « répéter ».")
                : GradeResult::juste();
        }

        $graines = count($payload['grille']['graines'] ?? []);
        $ramassees = count($execution['ramassees']);
        $retours = [];

        if ($execution['bloque']) {
            $retours[] = 'Le hamster se cogne après '.(count($execution['trajet']) - 1).' pas.';
        }

        if ($ramassees < $graines) {
            $manque = $graines - $ramassees;
            $retours[] = 'Il manque '.$manque.' graine'.($manque > 1 ? 's' : '').'.';
        }

        $arrivee = $payload['grille']['arrivee'] ?? null;

        if (! $execution['bloque'] && $arrivee !== null && $execution['fin'] !== array_map(intval(...), $arrivee)) {
            $retours[] = 'Il s’arrête en '.Programme::nomCase($execution['fin']).' au lieu de '.Programme::nomCase($arrivee).'.';
        }

        $score = $graines > 1 ? 0.5 * $ramassees / $graines : 0.0;

        return GradeResult::partiel($score, implode(' ', $retours));
    }

    /**
     * Programme de l'enfant, limité aux blocs de la palette.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $answer
     * @return list<array<string, mixed>>
     */
    public static function programmeDeLaPalette(array $payload, array $answer): array
    {
        $palette = self::palette($payload);
        $programme = Programme::normaliser($answer['programme'] ?? []);

        $filtre = function (array $instructions) use ($palette, &$filtre): array {
            $gardees = [];

            foreach ($instructions as $instruction) {
                if (! in_array($instruction['bloc'], $palette, true)) {
                    continue;
                }

                if ($instruction['bloc'] === 'repeter') {
                    $instruction['corps'] = $filtre($instruction['corps']);

                    if ($instruction['corps'] === []) {
                        continue;
                    }
                }

                $gardees[] = $instruction;
            }

            return $gardees;
        };

        return $filtre($programme);
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        if (self::construire($payload)) {
            return self::programmeDeLaPalette($payload, $answer) !== [];
        }

        $case = $answer['case'] ?? null;

        return is_array($case)
            && count($case) === 2
            && (int) $case[0] < $payload['grille']['largeur']
            && (int) $case[1] < $payload['grille']['hauteur'];
    }

    public function reglesReponse(): array
    {
        return [
            'programme' => ['nullable', 'array', 'max:'.Programme::MAX_INSTRUCTIONS],
            'programme.*' => ['array'],
            'programme.*.bloc' => ['required', Rule::in(Programme::BLOCS)],
            'programme.*.fois' => ['nullable', 'integer', 'min:2', 'max:'.Programme::MAX_FOIS],
            'programme.*.corps' => ['nullable', 'array', 'max:'.Programme::MAX_CORPS],
            'programme.*.corps.*.bloc' => ['required', Rule::in(array_diff(Programme::BLOCS, ['repeter']))],
            'case' => ['nullable', 'array', 'size:2'],
            'case.*' => ['integer', 'min:0', 'max:'.(self::TAILLE_MAX - 1)],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        if (! self::construire($payload)) {
            return isset($answer['case']) ? 'Case '.Programme::nomCase($answer['case']) : '—';
        }

        $programme = Programme::normaliser($answer['programme'] ?? []);

        return $programme === [] ? '—' : Programme::lisible($programme);
    }

    public function component(): string
    {
        return 'exercices.programmation';
    }
}
