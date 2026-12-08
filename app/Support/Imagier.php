<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Imagier commun aux quatre univers : un petit dessin à côté d'une étiquette, d'une bulle, d'une carte de memory
 * ou d'un choix de QCM quand son texte désigne une chose dessinable (« le chat », « a cat » → chat).
 * Les dessins et l'index des mots sont écrits par outils/imagier/dessiner.py dans resources/imagier ;
 * les couleurs (« rouge », « blue »…) sont montrées en pastilles.
 */
class Imagier
{
    /** @var array<string, string> Couleur → teinte de la pastille. */
    public const COULEURS = [
        'rouge' => '#e4572e', 'red' => '#e4572e',
        'orange' => '#f3a03a',
        'jaune' => '#f6c945', 'yellow' => '#f6c945',
        'vert' => '#4f9a3a', 'green' => '#4f9a3a',
        'bleu' => '#3b7fc4', 'blue' => '#3b7fc4',
        'violet' => '#8e6cc0', 'purple' => '#8e6cc0',
        'rose' => '#f4a6b8', 'pink' => '#f4a6b8',
        'marron' => '#7a4e2d', 'brown' => '#7a4e2d',
        'noir' => '#2b2d42', 'black' => '#2b2d42',
        'blanc' => '#ffffff', 'white' => '#ffffff',
        'gris' => '#9aa1ab', 'grey' => '#9aa1ab', 'gray' => '#9aa1ab',
        'turquoise' => '#2ec4b6',
        'ocre' => '#c98b2b',
        'vermillon' => '#e34234',
        'outremer' => '#3f51b5',
    ];

    /** Articles retirés au début du texte avant de chercher le mot. */
    private const ARTICLES = '/^(?:le |la |les |l’|un |une |des |du |de la |de l’|mon |ma |mes |ton |ta |tes |son |sa |ses |notre |votre |leur |leurs |nos |vos |ce |cet |cette |ces |a |an |the |some |my |your |his |her |our |their )/u';

    /** @var array<string, string>|null */
    private static ?array $mots = null;

    /** @var array<string, string> */
    private static array $dessins = [];

    /**
     * Nom du dessin pour ce texte (`couleur:#e4572e` pour une couleur), ou null si rien ne lui correspond.
     */
    public static function pour(?string $texte): ?string
    {
        $mot = self::normaliser((string) $texte);

        if ($mot === '' || mb_strlen($mot) > 30) {
            return null;
        }

        if (isset(self::COULEURS[$mot])) {
            return 'couleur:'.self::COULEURS[$mot];
        }

        $sansArticle = preg_replace(self::ARTICLES, '', $mot);

        return self::mots()[$mot] ?? self::mots()[$sansArticle]
            ?? (isset(self::COULEURS[$sansArticle]) ? 'couleur:'.self::COULEURS[$sansArticle] : null)
            ?? self::nomDansLeGroupe($sansArticle);
    }

    /**
     * Le nom d'un court groupe de mots : « tulipes jaunes » → tulipes, « cacao en poudre » → cacao, mais pas « pomme de terre » → pomme, « two dogs » → dogs.
     * On essaie les débuts du groupe (le nom vient d'abord en français), puis le dernier mot (l'adjectif anglais vient avant).
     */
    private static function nomDansLeGroupe(string $groupe): ?string
    {
        $mots = preg_split('/\s+/u', $groupe);

        if (count($mots) < 2 || count($mots) > 4) {
            return null;
        }

        for ($longueur = count($mots) - 1; $longueur >= 1; $longueur--) {
            $debut = implode(' ', array_slice($mots, 0, $longueur));
            $nomCompose = preg_match('/^(?:de|d’|à|au|aux)/u', $mots[$longueur]) === 1;

            if (! $nomCompose && isset(self::mots()[$debut])) {
                return self::mots()[$debut];
            }
        }

        return self::mots()[end($mots)] ?? null;
    }

    /**
     * Le dessin en SVG (décoratif : le texte reste écrit à côté), ou null.
     */
    public static function svg(?string $texte): ?HtmlString
    {
        $nom = self::pour($texte);

        if ($nom === null) {
            return null;
        }

        $svg = str_starts_with($nom, 'couleur:')
            ? '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><circle cx="32" cy="32" r="22" fill="'.substr($nom, 8).'" stroke="#2b2d42" stroke-width="2.5"/></svg>'
            : self::$dessins[$nom] ??= trim((string) file_get_contents(resource_path("imagier/{$nom}.svg")));

        return new HtmlString(str_replace('<svg ', '<svg class="imagier" aria-hidden="true" focusable="false" ', $svg));
    }

    /**
     * @return array<string, string> Mot → nom du dessin.
     */
    public static function mots(): array
    {
        return self::$mots ??= json_decode((string) file_get_contents(resource_path('imagier/mots.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function normaliser(string $texte): string
    {
        $texte = str_replace("'", '’', mb_strtolower(trim($texte)));

        return trim(rtrim($texte, '.!?…'));
    }
}
