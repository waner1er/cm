<?php

namespace App\Exercises;

/**
 * Fonds SVG à zones des types `carte_zones` (resources/svg/maps) et `schema_a_legender` (resources/svg/schemas).
 *
 * Chaque zone est un `<g data-zone="slug" data-nom="nom affiché" data-x data-y>` (x, y : position de l'étiquette,
 * dans le repère du viewBox). Les cartes sont produites à partir de Natural Earth et de france-geojson (voir Plan.md §6),
 * les schémas sont dessinés à la main.
 */
class FondsSvg
{
    /**
     * @var array<string, array{svg: string, largeur: float, hauteur: float, titre: string, zones: array<string, array{nom: string, x: float, y: float}>}>
     */
    private static array $cache = [];

    public static function chemin(string $dossier, string $nom): string
    {
        return resource_path("svg/{$dossier}/{$nom}.svg");
    }

    public static function existe(string $dossier, string $nom): bool
    {
        return preg_match('/^[a-z0-9-]+$/', $nom) === 1 && is_file(self::chemin($dossier, $nom));
    }

    /**
     * @return list<string>
     */
    public static function disponibles(string $dossier): array
    {
        return array_map(fn (string $fichier): string => basename($fichier, '.svg'), glob(resource_path("svg/{$dossier}/*.svg")) ?: []);
    }

    /**
     * @return array{svg: string, largeur: float, hauteur: float, titre: string, zones: array<string, array{nom: string, x: float, y: float}>}
     */
    public static function lire(string $dossier, string $nom): array
    {
        $cle = "{$dossier}/{$nom}";

        if (isset(self::$cache[$cle])) {
            return self::$cache[$cle];
        }

        $svg = (string) file_get_contents(self::chemin($dossier, $nom));
        preg_match('/viewBox="0 0 ([\d.]+) ([\d.]+)"/', $svg, $boite);
        preg_match('/data-titre="([^"]*)"/', $svg, $titre);
        preg_match_all('/<g data-zone="([^"]+)" data-nom="([^"]+)" data-x="([\d.-]+)" data-y="([\d.-]+)"/', $svg, $trouvees, PREG_SET_ORDER);

        $zones = [];

        foreach ($trouvees as [, $slug, $nomZone, $x, $y]) {
            $zones[$slug] = ['nom' => html_entity_decode($nomZone), 'x' => (float) $x, 'y' => (float) $y];
        }

        return self::$cache[$cle] = [
            'svg' => $svg,
            'largeur' => (float) ($boite[1] ?? 100),
            'hauteur' => (float) ($boite[2] ?? 100),
            'titre' => html_entity_decode($titre[1] ?? $nom),
            'zones' => $zones,
        ];
    }

    /**
     * Le SVG prêt à afficher : chaque zone reçoit un `data-etat` (inactif, choisi, juste, faux…) que la feuille de style colore.
     *
     * Avec `$interactif`, les zones actives deviennent des boutons atteignables au clavier.
     *
     * @param  array<string, string>  $etats  slug => état
     */
    public static function rendre(string $dossier, string $nom, array $etats = [], bool $interactif = false, string $classes = ''): string
    {
        $fond = self::lire($dossier, $nom);

        $svg = preg_replace_callback(
            '/<g data-zone="([^"]+)"/',
            function (array $m) use ($etats, $interactif, $fond): string {
                $etat = $etats[$m[1]] ?? null;
                $balise = $m[0].($etat === null ? '' : ' data-etat="'.e($etat).'"');

                if ($interactif && $etat !== 'inactif') {
                    $balise .= ' tabindex="0" role="button" aria-label="'.e($fond['zones'][$m[1]]['nom'] ?? $m[1]).'"';
                }

                return $balise;
            },
            $fond['svg'],
        ) ?? $fond['svg'];

        return preg_replace('/^<svg /', '<svg class="fond-svg '.e($classes).'" role="'.($interactif ? 'group' : 'img').'" aria-label="'.e($fond['titre']).'" ', trim($svg)) ?? $svg;
    }

    /**
     * Nom d'une zone avec une majuscule, pour commencer une phrase (« L’Afrique »).
     */
    public static function majuscule(string $nom): string
    {
        return mb_strtoupper(mb_substr($nom, 0, 1)).mb_substr($nom, 1);
    }
}
