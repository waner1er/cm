<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\GradeResult;
use Illuminate\Validation\Rule;

/**
 * Monnaie : l'enfant pose des pièces et des billets sur le comptoir pour payer un prix
 * ou pour rendre la monnaie. Montants en centimes.
 *
 * payload : { consigne, mode: payer|rendre, prix, donne? (rendre), pieces: [valeur, …], max_pieces? }
 * solution : { montant }   réponse : { pieces: [valeur, …] }
 */
class Monnaie implements ExerciseType
{
    /**
     * Pièces et billets en euros, en centimes.
     */
    public const VALEURS = [1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000];

    public static function slug(): string
    {
        return 'monnaie';
    }

    public static function libelle(): string
    {
        return 'Monnaie (pièces et billets)';
    }

    /**
     * « 3,50 € », « 12 € », « 0,05 € ».
     */
    public static function ecrire(int $centimes): string
    {
        $euros = intdiv($centimes, 100);
        $reste = $centimes % 100;

        return ($reste === 0 ? (string) $euros : $euros.','.str_pad((string) $reste, 2, '0', STR_PAD_LEFT))."\u{00A0}€";
    }

    /**
     * Nombre minimal de pièces et billets pour un montant (les valeurs de l'euro permettent la méthode gloutonne).
     *
     * @param  list<int>  $valeurs
     */
    public static function minimum(int $montant, array $valeurs): ?int
    {
        rsort($valeurs);
        $nombre = 0;

        foreach ($valeurs as $valeur) {
            $nombre += intdiv($montant, $valeur);
            $montant %= $valeur;
        }

        return $montant === 0 ? $nombre : null;
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.mode' => ['required', Rule::in(['payer', 'rendre'])],
            'payload.prix' => ['required', 'integer', 'min:1', 'max:20000'],
            'payload.donne' => ['required_if:payload.mode,rendre', 'integer', 'min:1', 'max:20000'],
            'payload.pieces' => ['required', 'array', 'min:2'],
            'payload.pieces.*' => ['required', 'integer', 'distinct', Rule::in(self::VALEURS)],
            'payload.max_pieces' => ['nullable', 'integer', 'min:1', 'max:30'],
            'solution.montant' => ['required', 'integer', 'min:1'],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $attendu = $payload['mode'] === 'payer' ? $payload['prix'] : ($payload['donne'] ?? 0) - $payload['prix'];

        if ($attendu !== (int) $solution['montant']) {
            return ['Le montant attendu devrait être '.self::ecrire(max(0, $attendu)).'.'];
        }

        $minimum = self::minimum($attendu, $payload['pieces']);

        if ($minimum === null) {
            return ['Impossible de faire '.self::ecrire($attendu).' avec ces pièces.'];
        }

        return isset($payload['max_pieces']) && $payload['max_pieces'] < $minimum
            ? ["Il faut au moins {$minimum} pièces et billets."]
            : [];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $pieces = array_map(intval(...), (array) ($answer['pieces'] ?? []));
        $total = array_sum($pieces);
        $montant = (int) $solution['montant'];

        if ($total !== $montant) {
            return GradeResult::faux('Tu as posé '.self::ecrire($total).', il fallait '.self::ecrire($montant).'.');
        }

        $maximum = $payload['max_pieces'] ?? null;

        if ($maximum !== null && count($pieces) > $maximum) {
            return GradeResult::partiel(0.5, 'Le compte est juste, mais on peut le faire avec '.self::minimum($montant, $payload['pieces']).' pièces et billets seulement.');
        }

        return GradeResult::juste();
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        $pieces = array_map(intval(...), (array) ($answer['pieces'] ?? []));

        return $pieces !== [] && array_diff($pieces, $payload['pieces']) === [];
    }

    public function reglesReponse(): array
    {
        return [
            'pieces' => ['nullable', 'array', 'max:40'],
            'pieces.*' => ['integer', Rule::in(self::VALEURS)],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $pieces = array_map(intval(...), (array) ($answer['pieces'] ?? []));

        return $pieces === [] ? '—' : implode(' + ', array_map(self::ecrire(...), $pieces)).' = '.self::ecrire(array_sum($pieces));
    }

    public function component(): string
    {
        return 'exercices.monnaie';
    }
}
