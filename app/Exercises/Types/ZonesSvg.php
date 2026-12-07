<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\FondsSvg;
use App\Exercises\GradeResult;
use Illuminate\Validation\Rule;

/**
 * Base commune aux exercices sur un fond SVG à zones (carte, schéma) :
 * - mode `cliquer` : toucher la zone demandée ;
 * - mode `etiquettes` : poser chaque étiquette sur sa zone (une étiquette par zone).
 *
 * payload : { consigne, {cle}: nom du fond, mode, zones?: [slug, …] (zones actives, toutes par défaut), etiquettes?: [string, …] }
 * solution : cliquer { zone } ; etiquettes { zones: [slug de chaque étiquette] }
 * réponse : cliquer { zone } ; etiquettes { placements: [slug de chaque étiquette | null] }
 */
abstract class ZonesSvg implements ExerciseType
{
    /**
     * Dossier des fonds dans resources/svg (maps, schemas).
     */
    abstract public static function dossier(): string;

    /**
     * Clé du payload qui nomme le fond (carte, schema).
     */
    abstract public static function cle(): string;

    public function rules(): array
    {
        $cle = static::cle();

        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            "payload.{$cle}" => ['required', 'string', Rule::in(FondsSvg::disponibles(static::dossier()))],
            'payload.mode' => ['required', Rule::in(['cliquer', 'etiquettes'])],
            'payload.zones' => ['nullable', 'array', 'min:2'],
            'payload.zones.*' => ['required', 'string', 'distinct'],
            'payload.etiquettes' => ['required_if:payload.mode,etiquettes', 'prohibited_unless:payload.mode,etiquettes', 'array', 'min:2', 'max:8'],
            'payload.etiquettes.*' => ['required', 'string', 'max:40', 'distinct'],
            'solution.zone' => ['required_if:payload.mode,cliquer', 'prohibited_unless:payload.mode,cliquer', 'string'],
            'solution.zones' => ['required_if:payload.mode,etiquettes', 'prohibited_unless:payload.mode,etiquettes', 'array'],
            'solution.zones.*' => ['required', 'string', 'distinct'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $existantes = array_keys(static::fond($payload)['zones']);
        $erreurs = [];

        foreach ($payload['zones'] ?? [] as $zone) {
            if (! in_array($zone, $existantes, true)) {
                $erreurs[] = "La zone « {$zone} » n’existe pas sur ce fond (zones : ".implode(', ', $existantes).').';
            }
        }

        $actives = static::zonesActives($payload);
        $attendues = $payload['mode'] === 'cliquer' ? [$solution['zone']] : $solution['zones'];

        foreach ($attendues as $zone) {
            if (! in_array($zone, $actives, true)) {
                $erreurs[] = "La réponse « {$zone} » n’est pas une zone active de ce fond.";
            }
        }

        if ($payload['mode'] === 'etiquettes' && count($solution['zones']) !== count($payload['etiquettes'])) {
            $erreurs[] = 'Il faut une zone pour chacune des '.count($payload['etiquettes']).' étiquettes.';
        }

        return $erreurs;
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $zones = static::fond($payload)['zones'];

        if ($payload['mode'] === 'cliquer') {
            $attendue = $solution['zone'];
            $touchee = $answer['zone'] ?? null;

            if ($touchee === $attendue) {
                return GradeResult::juste();
            }

            $ici = FondsSvg::majuscule($zones[$attendue]['nom']).' est ici, en vert.';

            return GradeResult::faux(isset($zones[$touchee]) ? "Tu as touché {$zones[$touchee]['nom']}. {$ici}" : $ici);
        }

        $malPlacees = [];

        foreach ($solution['zones'] as $rang => $zone) {
            if (($answer['placements'][$rang] ?? null) !== $zone) {
                $malPlacees[] = '« '.$payload['etiquettes'][$rang].' »';
            }
        }

        if ($malPlacees === []) {
            return GradeResult::juste();
        }

        $total = count($solution['zones']);
        $justes = $total - count($malPlacees);
        $phrase = count($malPlacees) === 1
            ? "{$malPlacees[0]} n’est pas à la bonne place."
            : implode(', ', array_slice($malPlacees, 0, -1)).' et '.end($malPlacees).' ne sont pas à la bonne place.';

        return GradeResult::partiel($justes / $total, "{$justes} sur {$total}. {$phrase} Regarde la correction.");
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $actives = static::zonesActives($payload);

        if ($payload['mode'] === 'cliquer') {
            return in_array($answer['zone'] ?? null, $actives, true);
        }

        $placements = array_map(fn (int $rang): mixed => $answer['placements'][$rang] ?? null, array_keys($payload['etiquettes']));

        return array_diff($placements, $actives) === [] && count(array_unique($placements)) === count($placements);
    }

    public function reglesReponse(): array
    {
        return [
            'zone' => ['nullable', 'string', 'max:60'],
            'placements' => ['nullable', 'array', 'max:8'],
            'placements.*' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $zones = static::fond($payload)['zones'];

        if ($payload['mode'] === 'cliquer') {
            return isset($answer['zone']) ? ($zones[$answer['zone']]['nom'] ?? '?') : '—';
        }

        if (empty($answer['placements'])) {
            return '—';
        }

        return implode(' · ', array_map(
            fn (int $rang, string $etiquette): string => $etiquette.' → '.(isset($answer['placements'][$rang]) ? ($zones[$answer['placements'][$rang]]['nom'] ?? '?') : '…'),
            array_keys($payload['etiquettes']),
            $payload['etiquettes'],
        ));
    }

    public function component(): string
    {
        return 'exercices.zones-svg';
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{svg: string, largeur: float, hauteur: float, titre: string, zones: array<string, array{nom: string, x: float, y: float}>}
     */
    public static function fond(array $payload): array
    {
        return FondsSvg::lire(static::dossier(), $payload[static::cle()]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public static function zonesActives(array $payload): array
    {
        return array_values($payload['zones'] ?? array_keys(static::fond($payload)['zones']));
    }
}
