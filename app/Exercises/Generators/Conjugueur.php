<?php

namespace App\Exercises\Generators;

use InvalidArgumentException;

/**
 * Conjugaison des verbes du programme de CM1 à l'indicatif : présent, imparfait, futur, passé composé.
 *
 * Couvre le 1er groupe (avec ses variantes : -cer, -ger, -eler / -eter, e ou é dans l'avant-dernière syllabe, -yer),
 * le 2e groupe, être, avoir et les huit irréguliers du programme (aller, faire, dire, venir, pouvoir, voir, vouloir, prendre).
 * Chaque forme est une liste de formes acceptées (« paie » et « paye »), la première étant celle montrée en correction.
 */
class Conjugueur
{
    public const TEMPS = ['present' => 'présent', 'imparfait' => 'imparfait', 'futur' => 'futur', 'passe_compose' => 'passé composé'];

    /**
     * Pronoms des six personnes (le premier est élidé devant une voyelle ou un h muet).
     */
    public const PRONOMS = ['je', 'tu', 'il / elle / on', 'nous', 'vous', 'ils / elles'];

    private const TERMINAISONS = [
        'imparfait' => ['ais', 'ais', 'ait', 'ions', 'iez', 'aient'],
        'futur' => ['ai', 'as', 'a', 'ons', 'ez', 'ont'],
    ];

    /**
     * Irréguliers : présent (6 formes), radical de l'imparfait, radical du futur, participe passé, auxiliaire.
     *
     * @var array<string, array{present: list<string>, imparfait: string, futur: string, participe: string, auxiliaire: string}>
     */
    private const IRREGULIERS = [
        'être' => ['present' => ['suis', 'es', 'est', 'sommes', 'êtes', 'sont'], 'imparfait' => 'ét', 'futur' => 'ser', 'participe' => 'été', 'auxiliaire' => 'avoir'],
        'avoir' => ['present' => ['ai', 'as', 'a', 'avons', 'avez', 'ont'], 'imparfait' => 'av', 'futur' => 'aur', 'participe' => 'eu', 'auxiliaire' => 'avoir'],
        'aller' => ['present' => ['vais', 'vas', 'va', 'allons', 'allez', 'vont'], 'imparfait' => 'all', 'futur' => 'ir', 'participe' => 'allé', 'auxiliaire' => 'être'],
        'faire' => ['present' => ['fais', 'fais', 'fait', 'faisons', 'faites', 'font'], 'imparfait' => 'fais', 'futur' => 'fer', 'participe' => 'fait', 'auxiliaire' => 'avoir'],
        'dire' => ['present' => ['dis', 'dis', 'dit', 'disons', 'dites', 'disent'], 'imparfait' => 'dis', 'futur' => 'dir', 'participe' => 'dit', 'auxiliaire' => 'avoir'],
        'venir' => ['present' => ['viens', 'viens', 'vient', 'venons', 'venez', 'viennent'], 'imparfait' => 'ven', 'futur' => 'viendr', 'participe' => 'venu', 'auxiliaire' => 'être'],
        'pouvoir' => ['present' => ['peux', 'peux', 'peut', 'pouvons', 'pouvez', 'peuvent'], 'imparfait' => 'pouv', 'futur' => 'pourr', 'participe' => 'pu', 'auxiliaire' => 'avoir'],
        'voir' => ['present' => ['vois', 'vois', 'voit', 'voyons', 'voyez', 'voient'], 'imparfait' => 'voy', 'futur' => 'verr', 'participe' => 'vu', 'auxiliaire' => 'avoir'],
        'vouloir' => ['present' => ['veux', 'veux', 'veut', 'voulons', 'voulez', 'veulent'], 'imparfait' => 'voul', 'futur' => 'voudr', 'participe' => 'voulu', 'auxiliaire' => 'avoir'],
        'prendre' => ['present' => ['prends', 'prends', 'prend', 'prenons', 'prenez', 'prennent'], 'imparfait' => 'pren', 'futur' => 'prendr', 'participe' => 'pris', 'auxiliaire' => 'avoir'],
    ];

    /**
     * Verbes du 1er groupe qui doublent la consonne devant un e muet (les autres en -eler / -eter prennent un accent grave).
     */
    private const DOUBLENT = ['appeler', 'rappeler', 'épeler', 'jeter', 'rejeter', 'feuilleter'];

    /**
     * Verbes conjugués avec l'auxiliaire être au passé composé (en plus d'aller et venir).
     */
    private const AVEC_ETRE = ['arriver', 'entrer', 'rentrer', 'rester', 'tomber', 'monter', 'retourner', 'partir', 'sortir', 'naître', 'mourir', 'devenir', 'revenir'];

    /**
     * Verbes du 2e groupe connus (les autres verbes en -ir du programme sont irréguliers).
     */
    private const DEUXIEME_GROUPE = ['finir', 'choisir', 'grandir', 'réussir', 'remplir', 'obéir', 'réfléchir', 'rougir', 'applaudir', 'bâtir', 'nourrir', 'punir', 'salir', 'ralentir', 'agir', 'atterrir', 'grossir', 'maigrir', 'vieillir', 'guérir', 'avertir', 'saisir'];

    /**
     * Les six formes du verbe au temps demandé.
     *
     * @return list<list<string>> Formes acceptées pour je, tu, il, nous, vous, ils.
     */
    public static function conjuguer(string $verbe, string $temps): array
    {
        return match ($temps) {
            'present' => self::present($verbe),
            'imparfait' => self::imparfait($verbe),
            'futur' => self::futur($verbe),
            'passe_compose' => self::passeCompose($verbe),
            default => throw new InvalidArgumentException("Temps inconnu : {$temps}"),
        };
    }

    public static function groupe(string $verbe): int
    {
        return match (true) {
            isset(self::IRREGULIERS[$verbe]) => 3,
            in_array($verbe, self::DEUXIEME_GROUPE, true) => 2,
            str_ends_with($verbe, 'er') => 1,
            default => throw new InvalidArgumentException("Verbe non pris en charge : {$verbe}"),
        };
    }

    public static function auxiliaire(string $verbe): string
    {
        return self::IRREGULIERS[$verbe]['auxiliaire'] ?? (in_array($verbe, self::AVEC_ETRE, true) ? 'être' : 'avoir');
    }

    public static function participe(string $verbe): string
    {
        return self::IRREGULIERS[$verbe]['participe'] ?? match (self::groupe($verbe)) {
            1 => mb_substr($verbe, 0, -2).'é',
            default => mb_substr($verbe, 0, -2).'i',
        };
    }

    /**
     * Pronom à afficher devant une forme : « j' » devant une voyelle ou un h muet.
     */
    public static function pronom(int $personne, string $forme): string
    {
        return $personne === 0 && preg_match('/^[aeiouyéèêâîôûh]/u', $forme) === 1 ? "j'" : self::PRONOMS[$personne];
    }

    /**
     * @return list<list<string>>
     */
    private static function present(string $verbe): array
    {
        if (isset(self::IRREGULIERS[$verbe])) {
            return array_map(fn (string $forme): array => [$forme], self::IRREGULIERS[$verbe]['present']);
        }

        if (self::groupe($verbe) === 2) {
            $radical = mb_substr($verbe, 0, -2);

            return self::seules([$radical.'is', $radical.'is', $radical.'it', $radical.'issons', $radical.'issez', $radical.'issent']);
        }

        $radical = mb_substr($verbe, 0, -2);
        $formes = [];

        foreach (['e', 'es', 'e', 'ons', 'ez', 'ent'] as $personne => $terminaison) {
            $formes[] = in_array($personne, [3, 4], true)
                ? [self::devantAouO($radical, $terminaison).$terminaison]
                : self::radicalDevantEMuet($verbe, $radical, $terminaison);
        }

        return $formes;
    }

    /**
     * @return list<list<string>>
     */
    private static function imparfait(string $verbe): array
    {
        $radical = match (true) {
            isset(self::IRREGULIERS[$verbe]) => self::IRREGULIERS[$verbe]['imparfait'],
            self::groupe($verbe) === 2 => mb_substr($verbe, 0, -2).'iss',
            default => mb_substr($verbe, 0, -2),
        };

        return self::seules(array_map(
            fn (string $terminaison): string => (self::groupe($verbe) === 1 ? self::devantAouO($radical, $terminaison) : $radical).$terminaison,
            self::TERMINAISONS['imparfait'],
        ));
    }

    /**
     * @return list<list<string>>
     */
    private static function futur(string $verbe): array
    {
        $radicaux = match (true) {
            isset(self::IRREGULIERS[$verbe]) => [self::IRREGULIERS[$verbe]['futur']],
            self::groupe($verbe) === 2 => [$verbe],
            $verbe === 'envoyer' || $verbe === 'renvoyer' => [mb_substr($verbe, 0, -5).'verr'],
            default => self::radicalDevantEMuet($verbe, mb_substr($verbe, 0, -2), 'er'),
        };

        return array_map(
            fn (string $terminaison): array => array_map(fn (string $radical): string => $radical.$terminaison, $radicaux),
            self::TERMINAISONS['futur'],
        );
    }

    /**
     * @return list<list<string>>
     */
    private static function passeCompose(string $verbe): array
    {
        $participe = self::participe($verbe);
        $auxiliaire = self::auxiliaire($verbe);
        $presentAuxiliaire = self::IRREGULIERS[$auxiliaire]['present'];

        if ($auxiliaire === 'avoir') {
            return self::seules(array_map(fn (string $aux): string => "{$aux} {$participe}", $presentAuxiliaire));
        }

        $accords = [
            [$participe, $participe.'e'],
            [$participe, $participe.'e'],
            [$participe, $participe.'e'],
            [$participe.'s', $participe.'es'],
            [$participe.'s', $participe.'es', $participe, $participe.'e'],
            [$participe.'s', $participe.'es'],
        ];

        return array_map(
            fn (string $aux, array $participes): array => array_map(fn (string $accord): string => "{$aux} {$accord}", $participes),
            $presentAuxiliaire,
            $accords,
        );
    }

    /**
     * Forme d'un verbe du 1er groupe quand la terminaison commence par un e muet
     * (je, tu, il, ils au présent ; « er » du futur) : appelle, achète, lève, espère, nettoie, paie / paye.
     *
     * @return list<string> Formes acceptées : radical modifié + terminaison.
     */
    private static function radicalDevantEMuet(string $verbe, string $radical, string $terminaison): array
    {
        $consonne = '[^aeiouyàâäéèêëîïôöûü]';

        return match (true) {
            preg_match('/e([lt])$/u', $radical, $morceaux) === 1 => in_array($verbe, self::DOUBLENT, true)
                ? [$radical.$morceaux[1].$terminaison]
                : [self::accentGrave($radical).$terminaison],
            // espérer : « j'espère » ; au futur « espérerai », et « espèrerai » (orthographe rectifiée) accepté.
            preg_match("/é{$consonne}+$/u", $radical) === 1 => $terminaison === 'er'
                ? [$radical.$terminaison, self::accentGrave($radical).$terminaison]
                : [self::accentGrave($radical).$terminaison],
            // lever, mener, peser : e muet suivi d'une seule consonne.
            preg_match("/e{$consonne}$/u", $radical) === 1 && preg_match('/[cg]$/u', $radical) !== 1 => [self::accentGrave($radical).$terminaison],
            preg_match('/[ou]y$/u', $radical) === 1 => [mb_substr($radical, 0, -1).'i'.$terminaison],
            str_ends_with($radical, 'ay') => [mb_substr($radical, 0, -1).'i'.$terminaison, $radical.$terminaison],
            default => [$radical.$terminaison],
        };
    }

    /**
     * Remplace le dernier e ou é du radical par è.
     */
    private static function accentGrave(string $radical): string
    {
        return preg_replace('/[eé]([^aeiouyéèê]+)$/u', 'è$1', $radical) ?? $radical;
    }

    /**
     * -cer → ç, -ger → ge devant a et o (commençons, mangeais).
     */
    private static function devantAouO(string $radical, string $terminaison): string
    {
        if (preg_match('/^[ao]/u', $terminaison) !== 1) {
            return $radical;
        }

        return match (true) {
            str_ends_with($radical, 'c') => mb_substr($radical, 0, -1).'ç',
            str_ends_with($radical, 'g') => $radical.'e',
            default => $radical,
        };
    }

    /**
     * @param  list<string>  $formes
     * @return list<list<string>>
     */
    private static function seules(array $formes): array
    {
        return array_map(fn (string $forme): array => [$forme], $formes);
    }
}
