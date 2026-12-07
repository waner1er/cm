<?php

namespace App\Exercises\Generators;

use Random\Randomizer;

/**
 * Tableaux de conjugaison tirés au hasard (`conjugaison_tableau`), formes calculées par le `Conjugueur`.
 * Difficulté 1 : 3 personnes ; 2 et 3 : 4 personnes ou le tableau complet.
 */
abstract class GenerateurConjugaison implements Generateur
{
    /**
     * Verbes réguliers du 1er groupe, conjugués avec avoir au passé composé.
     */
    protected const PREMIER_GROUPE = ['chanter', 'jouer', 'parler', 'regarder', 'danser', 'écouter', 'aimer', 'marcher', 'travailler', 'dessiner', 'porter', 'sauter', 'chercher', 'trouver', 'demander', 'raconter', 'habiter', 'donner', 'fermer', 'penser', 'rêver', 'gagner', 'oublier', 'crier'];

    /**
     * Verbes du 1er groupe conjugués avec être au passé composé.
     */
    protected const PREMIER_GROUPE_ETRE = ['arriver', 'tomber', 'rester', 'entrer', 'rentrer', 'monter'];

    protected const DEUXIEME_GROUPE = ['finir', 'choisir', 'grandir', 'réussir', 'remplir', 'obéir', 'réfléchir', 'rougir', 'applaudir', 'bâtir', 'nourrir', 'punir', 'ralentir', 'atterrir', 'guérir', 'saisir'];

    protected const IRREGULIERS = ['aller', 'faire', 'dire', 'venir', 'pouvoir', 'voir', 'vouloir', 'prendre'];

    protected const ETRE_AVOIR = ['être', 'avoir'];

    /**
     * Verbes possibles et temps pour une difficulté.
     *
     * @return array{verbes: list<string>, temps: list<string>}
     */
    abstract protected function tirage(int $difficulte): array;

    public function generer(int $difficulte, Randomizer $hasard): ExerciceGenere
    {
        ['verbes' => $verbes, 'temps' => $temps] = $this->tirage($difficulte);
        $verbe = $verbes[$hasard->getInt(0, count($verbes) - 1)];
        $temps = $temps[$hasard->getInt(0, count($temps) - 1)];
        $formes = Conjugueur::conjuguer($verbe, $temps);

        $nombre = $difficulte === 1 ? 3 : ($hasard->getInt(0, 1) === 1 ? 6 : 4);
        $personnes = $hasard->pickArrayKeys(range(0, 5), $nombre);
        sort($personnes);

        return new ExerciceGenere(
            'conjugaison_tableau',
            $difficulte,
            [
                'consigne' => 'Conjugue le verbe au temps demandé.',
                'verbe' => $verbe,
                'temps' => Conjugueur::TEMPS[$temps],
                'personnes' => array_map(fn (int $personne): string => Conjugueur::pronom($personne, $formes[$personne][0]), $personnes),
            ],
            ['formes' => array_map(fn (int $personne): array => $formes[$personne], $personnes)],
            $this->explication($verbe, $temps, $formes),
            self::indice($temps),
        );
    }

    /**
     * @param  list<list<string>>  $formes
     */
    protected function explication(string $verbe, string $temps, array $formes): string
    {
        $groupe = Conjugueur::groupe($verbe);

        return match ($temps) {
            'present' => match ($groupe) {
                1 => 'Au présent, les verbes du 1er groupe se terminent par -e, -es, -e, -ons, -ez, -ent.',
                2 => 'Au présent, les verbes du 2e groupe se terminent par -is, -is, -it, -issons, -issez, -issent.',
                default => "« {$verbe} » est un verbe irrégulier : son présent s'apprend par cœur.",
            },
            'imparfait' => 'À l’imparfait, les terminaisons sont toujours -ais, -ais, -ait, -ions, -iez, -aient'
                .($groupe === 2 ? ', après le radical en -iss- (nous finissons → je finissais).' : '.'),
            'futur' => $groupe === 3
                ? "Au futur, « {$verbe} » change de radical : ".mb_substr($formes[0][0], 0, -2).'-, puis les terminaisons -ai, -as, -a, -ons, -ez, -ont.'
                : 'Au futur, on part de l’infinitif et on ajoute -ai, -as, -a, -ons, -ez, -ont.',
            default => 'Passé composé = auxiliaire '.Conjugueur::auxiliaire($verbe).' au présent + participe passé « '.Conjugueur::participe($verbe).' ».'
                .(Conjugueur::auxiliaire($verbe) === 'être' ? ' Avec être, le participe s’accorde avec le sujet (elle est '.Conjugueur::participe($verbe).'e).' : ''),
        };
    }

    public static function indice(string $temps): string
    {
        return match ($temps) {
            'present' => 'Cherche d’abord le groupe du verbe : -er (1er groupe), -ir avec -issons (2e groupe), ou verbe irrégulier.',
            'imparfait' => 'À l’imparfait : -ais, -ais, -ait, -ions, -iez, -aient.',
            'futur' => 'Au futur, on entend le « r » : -rai, -ras, -ra, -rons, -rez, -ront.',
            default => 'Écris l’auxiliaire (avoir ou être) au présent, puis le participe passé.',
        };
    }
}
