<?php

namespace App\Exercises\Generators;

/**
 * Verbes du 1er groupe qui changent de radical.
 * 1 — -cer et -ger au présent ; 2 — -eler / -eter, e ou é dans l'avant-dernière syllabe, -yer au présent ;
 * 3 — tous ces verbes au présent, à l'imparfait ou au futur.
 */
class VerbesPremierGroupeParticuliers extends GenerateurConjugaison
{
    private const CER_GER = ['commencer', 'lancer', 'avancer', 'placer', 'effacer', 'manger', 'nager', 'ranger', 'partager', 'voyager', 'changer', 'bouger'];

    private const AUTRES = ['appeler', 'jeter', 'épeler', 'acheter', 'geler', 'lever', 'mener', 'promener', 'peser', 'espérer', 'préférer', 'répéter', 'nettoyer', 'essuyer', 'employer', 'aboyer', 'envoyer', 'payer', 'essayer'];

    public static function notion(): string
    {
        return 'fr-verbes-1er-groupe-particuliers';
    }

    protected function tirage(int $difficulte): array
    {
        return match ($difficulte) {
            1 => ['verbes' => self::CER_GER, 'temps' => ['present']],
            2 => ['verbes' => self::AUTRES, 'temps' => ['present']],
            default => ['verbes' => [...self::CER_GER, ...self::AUTRES], 'temps' => ['present', 'imparfait', 'futur']],
        };
    }

    protected function explication(string $verbe, string $temps, array $formes): string
    {
        $radical = mb_substr($verbe, 0, -2);

        $regle = match (true) {
            str_ends_with($radical, 'c') => 'Devant a et o, le c devient ç pour garder le son « s » : nous commençons, je commençais.',
            str_ends_with($radical, 'g') => 'Devant a et o, on ajoute un e après le g pour garder le son « je » : nous mangeons, je mangeais.',
            $verbe === 'envoyer' => 'Le y devient i devant un e muet (j’envoie) ; au futur, envoyer change de radical : j’enverrai.',
            str_ends_with($radical, 'ay') => 'Pour les verbes en -ayer, les deux écritures sont acceptées : je paie ou je paye.',
            str_ends_with($radical, 'y') => 'Devant un e muet, le y devient i : je nettoie, j’essuierai. Il reste y devant -ons, -ez et à l’imparfait.',
            in_array($verbe, ['appeler', 'jeter', 'épeler'], true) => 'Devant un e muet, '.$verbe.' double sa consonne : il '.Conjugueur::conjuguer($verbe, 'present')[2][0].', mais nous '.Conjugueur::conjuguer($verbe, 'present')[3][0].'.',
            default => 'Devant un e muet, le e (ou le é) devient è : il '.Conjugueur::conjuguer($verbe, 'present')[2][0].', mais nous '.Conjugueur::conjuguer($verbe, 'present')[3][0].'.',
        };

        return $regle.' '.parent::explication($verbe, $temps, $formes);
    }
}
