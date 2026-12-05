<?php

namespace App\Exercises;

/**
 * Recalcule en PHP les énoncés qui sont un calcul simple (« Combien font 7 × 8 ? », « 9 × 6 = … »)
 * et vérifie que la réponse attendue est juste. Les autres énoncés sont ignorés.
 */
class VerificateurCalcul
{
    private const NOMBRE = '(\d[\d \x{00A0}\x{202F}]*(?:[,.]\d+)?)';

    private const OPERATEUR = '([×x*+\-−÷:])';

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $solution
     * @return list<string> Message d'erreur si la réponse attendue est fausse.
     */
    public static function erreurs(string $type, array $payload, array $solution): array
    {
        $attendue = match ($type) {
            'qcm' => $payload['choix'][(int) ($solution['index'] ?? -1)] ?? null,
            'saisie_courte' => $solution['reponses'][0] ?? null,
            default => null,
        };

        $resultat = self::calculer((string) ($payload['question'] ?? ''));

        if ($attendue === null || $resultat === null || Normaliseur::correspond((string) $attendue, [self::formater($resultat)])) {
            return [];
        }

        return ['Calcul : le résultat est '.self::formater($resultat).", pas {$attendue}."];
    }

    /**
     * Résultat de l'énoncé s'il se réduit à « a opérateur b », sinon null.
     */
    public static function calculer(string $enonce): ?float
    {
        $motif = '/^(?:combien font\s+|calcule\s*:?\s*)?'.self::NOMBRE.'\s*'.self::OPERATEUR.'\s*'.self::NOMBRE.'\s*(?:=\s*(?:…|\.\.\.|\?)?|\?)?\s*$/iu';

        if (preg_match($motif, trim($enonce), $morceaux) !== 1) {
            return null;
        }

        $a = self::versNombre($morceaux[1]);
        $b = self::versNombre($morceaux[3]);

        return match ($morceaux[2]) {
            '×', 'x', '*' => $a * $b,
            '+' => $a + $b,
            '-', '−' => $a - $b,
            default => $b == 0.0 ? null : $a / $b,
        };
    }

    private static function versNombre(string $texte): float
    {
        return (float) str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], $texte);
    }

    private static function formater(float $nombre): string
    {
        return str_replace('.', ',', rtrim(rtrim(number_format($nombre, 3, '.', ''), '0'), '.'));
    }
}
