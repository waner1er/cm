<?php

namespace App\Exercises\Types;

use App\Exercises\Contracts\ExerciseType;
use App\Exercises\Geometrie;
use App\Exercises\GradeResult;

/**
 * Géométrie guidée : l'enfant trace sur un quadrillage (points aimantés sur les nœuds) et la figure est
 * corrigée par des contraintes plutôt que comparée à un dessin exact.
 *
 * Objets (réponse, figure donnée, exemple) — coordonnées en carreaux, y vers le bas :
 *   { type: point, x, y, nom? } · { type: segment, a: [x, y], b: [x, y] } · { type: droite, a, b }
 *   · { type: cercle, centre: [x, y], point: [x, y] (un point du cercle) }
 *
 * payload : { consigne, grille: { largeur, hauteur }, fond?: quadrillage | pointe, outils?: [...], figure?: [objets] }
 * solution : { contraintes: [...], exemple: [objets] (une figure juste, vérifiée à l'import et montrée dans l'aperçu) }
 * réponse : { objets: [objets] }
 *
 * Contraintes :
 *   polygone       { sommets, cotes_egaux?, angles_droits?: n | "tous", longueurs?: [..], paralleles?: n, passe_par?: [[x, y]] }
 *   segment        { de: [x, y], a: [x, y], libelle? }
 *   longueur       { valeur, depuis?: [x, y], libelle? }
 *   perpendiculaire / parallele  { a: [x, y], b: [x, y] (droite de référence), passant_par?: [x, y], libelle? }
 *   cercle         { centre?: [x, y], rayon?, libelle? }
 *   point          { position: [x, y], libelle? }
 *   symetrique     { axe: [[x, y], [x, y]], segments: [[[x, y], [x, y]], …] }
 *   reproduction   { segments: [[[x, y], [x, y]], …] } (même figure, à n'importe quel endroit du quadrillage)
 */
class GeometrieGuidee implements ExerciseType
{
    /**
     * Taille d'un carreau et marge autour du quadrillage, en unités SVG (mêmes valeurs dans `resources/js/geometrie.js`).
     */
    public const TAILLE = 40;

    public const MARGE = 20;

    public const OUTILS = ['point', 'segment', 'droite', 'cercle', 'regle', 'equerre'];

    public const OBJETS = ['point', 'segment', 'droite', 'cercle'];

    public const CONTRAINTES = ['polygone', 'segment', 'longueur', 'perpendiculaire', 'parallele', 'cercle', 'point', 'symetrique', 'reproduction'];

    /**
     * Outil nécessaire pour satisfaire chaque contrainte (au moins un des outils listés).
     */
    private const OUTILS_REQUIS = [
        'polygone' => ['segment'],
        'segment' => ['segment'],
        'longueur' => ['segment'],
        'perpendiculaire' => ['segment', 'droite'],
        'parallele' => ['segment', 'droite'],
        'cercle' => ['cercle'],
        'point' => ['point', 'segment'],
        'symetrique' => ['segment'],
        'reproduction' => ['segment'],
    ];

    public static function slug(): string
    {
        return 'geometrie_guidee';
    }

    public static function libelle(): string
    {
        return 'Géométrie guidée';
    }

    /**
     * Outils proposés à l'enfant (gomme et annuler sont toujours là).
     *
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public static function outils(array $payload): array
    {
        return array_values(array_intersect(self::OUTILS, $payload['outils'] ?? ['point', 'segment', 'droite', 'cercle', 'regle', 'equerre']));
    }

    public function rules(): array
    {
        return [
            'payload.consigne' => ['required', 'string', 'max:300'],
            'payload.grille.largeur' => ['required', 'integer', 'min:4', 'max:24'],
            'payload.grille.hauteur' => ['required', 'integer', 'min:4', 'max:16'],
            'payload.fond' => ['sometimes', 'in:quadrillage,pointe'],
            'payload.outils' => ['sometimes', 'array', 'min:1'],
            'payload.outils.*' => ['in:'.implode(',', self::OUTILS)],
            'payload.figure' => ['sometimes', 'array', 'max:40'],
            'payload.figure.*.type' => ['required', 'in:'.implode(',', self::OBJETS)],
            'payload.figure.*.nom' => ['nullable', 'string', 'max:4'],
            'solution.contraintes' => ['required', 'array', 'min:1', 'max:8'],
            'solution.contraintes.*.type' => ['required', 'in:'.implode(',', self::CONTRAINTES)],
            'solution.contraintes.*.libelle' => ['nullable', 'string', 'max:120'],
            'solution.exemple' => ['required', 'array', 'min:1', 'max:40'],
            'solution.exemple.*.type' => ['required', 'in:'.implode(',', self::OBJETS)],
        ];
    }

    public function coherence(array $payload, array $solution): array
    {
        $erreurs = [];
        $largeur = $payload['grille']['largeur'];
        $hauteur = $payload['grille']['hauteur'];

        foreach (['figure' => $payload['figure'] ?? [], 'exemple' => $solution['exemple']] as $nom => $objets) {
            foreach ($objets as $rang => $objet) {
                foreach (self::points($objet) as $point) {
                    if (! self::dansLaGrille($point, $largeur, $hauteur)) {
                        $erreurs[] = ucfirst($nom).', objet '.($rang + 1).' : point hors du quadrillage ou mal écrit.';

                        continue 2;
                    }
                }
            }
        }

        $outils = self::outils($payload);

        foreach ($solution['contraintes'] as $rang => $contrainte) {
            if (array_intersect(self::OUTILS_REQUIS[$contrainte['type']], $outils) === []) {
                $erreurs[] = 'Contrainte '.($rang + 1).' : il faut l’outil '.implode(' ou ', self::OUTILS_REQUIS[$contrainte['type']]).'.';
            }

            foreach (self::pointsDeContrainte($contrainte) as $point) {
                if (! self::dansLaGrille($point, $largeur, $hauteur)) {
                    $erreurs[] = 'Contrainte '.($rang + 1).' : point hors du quadrillage ou mal écrit.';
                    break;
                }
            }
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        $resultat = $this->grade($payload, $solution, ['objets' => $solution['exemple']]);

        return $resultat->correct ? [] : ['L’exemple de solution ne respecte pas les contraintes : '.$resultat->feedback];
    }

    public function grade(array $payload, array $solution, array $answer): GradeResult
    {
        $objets = self::objetsValides((array) ($answer['objets'] ?? []));
        $segments = Geometrie::segments($objets);
        $verifications = [];

        foreach ($solution['contraintes'] as $contrainte) {
            array_push($verifications, ...$this->verifier($contrainte, $objets, $segments));
        }

        $reussies = count(array_filter($verifications, fn (array $verification): bool => $verification[0]));

        if ($reussies === count($verifications)) {
            return GradeResult::juste();
        }

        $messages = array_values(array_unique(array_filter(array_map(
            fn (array $verification): ?string => $verification[0] ? null : $verification[1],
            $verifications,
        ))));

        return GradeResult::partiel($reussies / count($verifications), implode(' ', array_slice($messages, 0, 3)));
    }

    public function estRepondu(array $payload, array $answer): bool
    {
        return self::objetsValides((array) ($answer['objets'] ?? [])) !== [];
    }

    public function reglesReponse(): array
    {
        return [
            'objets' => ['nullable', 'array', 'max:80'],
            'objets.*.type' => ['required', 'in:'.implode(',', self::OBJETS)],
            'objets.*.x' => ['nullable', 'numeric'],
            'objets.*.y' => ['nullable', 'numeric'],
            'objets.*.a' => ['nullable', 'array', 'size:2'],
            'objets.*.b' => ['nullable', 'array', 'size:2'],
            'objets.*.centre' => ['nullable', 'array', 'size:2'],
            'objets.*.point' => ['nullable', 'array', 'size:2'],
        ];
    }

    public function reponseLisible(array $payload, array $answer): string
    {
        $objets = self::objetsValides((array) ($answer['objets'] ?? []));

        if ($objets === []) {
            return '—';
        }

        $noms = ['point' => ['point', 'points'], 'segment' => ['segment', 'segments'], 'droite' => ['droite', 'droites'], 'cercle' => ['cercle', 'cercles']];
        $comptes = array_count_values(array_column($objets, 'type'));

        return implode(', ', array_map(
            fn (string $type, int $nombre): string => $nombre.' '.$noms[$type][$nombre > 1 ? 1 : 0],
            array_keys($comptes),
            $comptes,
        ));
    }

    public function component(): string
    {
        return 'exercices.geometrie-guidee';
    }

    /**
     * Le polygone retenu pour la contrainte `polygone` (le plus juste trouvé), pour afficher les lettres
     * A, B, C… sur la correction : les retours en parlent (« Ton angle en C n'est pas droit »).
     *
     * @param  array<string, mixed>  $solution
     * @param  array<string, mixed>  $answer
     * @return list<array{0: float, 1: float}>|null
     */
    public static function polygoneRetenu(array $solution, array $answer): ?array
    {
        $contrainte = collect($solution['contraintes'])->firstWhere('type', 'polygone');

        if ($contrainte === null) {
            return null;
        }

        return (new self)->meilleurPolygone($contrainte, Geometrie::segments(self::objetsValides((array) ($answer['objets'] ?? []))))[0];
    }

    /**
     * Objets bien formés (les autres sont ignorés), coordonnées en nombres.
     *
     * @param  array<int, mixed>  $objets
     * @return list<array<string, mixed>>
     */
    public static function objetsValides(array $objets): array
    {
        $valides = [];

        foreach ($objets as $objet) {
            if (! is_array($objet) || ! in_array($objet['type'] ?? null, self::OBJETS, true)) {
                continue;
            }

            $points = self::points($objet);

            if ($points === null) {
                continue;
            }

            $valides[] = match ($objet['type']) {
                'point' => ['type' => 'point', 'x' => $points[0][0], 'y' => $points[0][1], ...(isset($objet['nom']) ? ['nom' => (string) $objet['nom']] : [])],
                'segment', 'droite' => ['type' => $objet['type'], 'a' => $points[0], 'b' => $points[1]],
                'cercle' => ['type' => 'cercle', 'centre' => $points[0], 'point' => $points[1]],
            };
        }

        return $valides;
    }

    /**
     * Points qui définissent un objet, ou null s'il est mal écrit.
     *
     * @param  array<string, mixed>  $objet
     * @return list<array{0: float, 1: float}>|null
     */
    public static function points(array $objet): ?array
    {
        $bruts = match ($objet['type'] ?? null) {
            'point' => [[$objet['x'] ?? null, $objet['y'] ?? null]],
            'segment', 'droite' => [$objet['a'] ?? null, $objet['b'] ?? null],
            'cercle' => [$objet['centre'] ?? null, $objet['point'] ?? null],
            default => [],
        };

        $points = [];

        foreach ($bruts as $brut) {
            if (! is_array($brut) || count($brut) !== 2 || ! is_numeric($brut[0] ?? null) || ! is_numeric($brut[1] ?? null)) {
                return null;
            }

            $points[] = Geometrie::point(array_values($brut));
        }

        return $points === [] ? null : $points;
    }

    /**
     * @param  array{0: float, 1: float}  $point
     */
    private static function dansLaGrille(array $point, int $largeur, int $hauteur): bool
    {
        return $point[0] >= -Geometrie::EPSILON && $point[0] <= $largeur + Geometrie::EPSILON
            && $point[1] >= -Geometrie::EPSILON && $point[1] <= $hauteur + Geometrie::EPSILON;
    }

    /**
     * @param  array<string, mixed>  $contrainte
     * @return list<array{0: float, 1: float}>
     */
    private static function pointsDeContrainte(array $contrainte): array
    {
        $points = [];

        foreach (['de', 'a', 'b', 'depuis', 'passant_par', 'centre', 'position'] as $cle) {
            if (isset($contrainte[$cle])) {
                $points[] = $contrainte[$cle];
            }
        }

        foreach ([...($contrainte['passe_par'] ?? []), ...($contrainte['axe'] ?? [])] as $point) {
            $points[] = $point;
        }

        foreach ($contrainte['segments'] ?? [] as $segment) {
            array_push($points, ...(is_array($segment) ? $segment : [null]));
        }

        return array_map(
            fn (mixed $point): array => is_array($point) && count($point) === 2 && is_numeric($point[0] ?? null) && is_numeric($point[1] ?? null)
                ? Geometrie::point($point)
                : [INF, INF],
            $points,
        );
    }

    /**
     * Vérifications d'une contrainte : [réussie, message pour l'enfant si ratée].
     *
     * @param  array<string, mixed>  $contrainte
     * @param  list<array<string, mixed>>  $objets
     * @param  list<array{0: array, 1: array}>  $segments
     * @return list<array{0: bool, 1: string}>
     */
    private function verifier(array $contrainte, array $objets, array $segments): array
    {
        $libelle = $contrainte['libelle'] ?? null;

        return match ($contrainte['type']) {
            'polygone' => $this->meilleurPolygone($contrainte, $segments)[1],
            'segment' => [[
                collect($segments)->contains(fn (array $s): bool => Geometrie::memeSegment($s, [Geometrie::point($contrainte['de']), Geometrie::point($contrainte['a'])])),
                'Je ne trouve pas '.($libelle ?? 'le segment demandé').'.',
            ]],
            'longueur' => [[
                collect($segments)->contains(fn (array $s): bool => abs(Geometrie::distance(...$s) - $contrainte['valeur']) <= Geometrie::EPSILON
                    && (! isset($contrainte['depuis']) || Geometrie::memePoint($s[0], $contrainte['depuis']) || Geometrie::memePoint($s[1], $contrainte['depuis']))),
                'Je ne trouve pas '.($libelle ?? 'de segment de '.Geometrie::ecrireLongueur((float) $contrainte['valeur'])).'.',
            ]],
            'perpendiculaire', 'parallele' => [[
                $this->ligneTrouvee($contrainte, $objets, $segments),
                'Je ne trouve pas '.($libelle ?? ($contrainte['type'] === 'perpendiculaire' ? 'la droite perpendiculaire demandée' : 'la droite parallèle demandée')).'.',
            ]],
            'cercle' => [[
                collect($objets)->contains(fn (array $objet): bool => $objet['type'] === 'cercle'
                    && (! isset($contrainte['centre']) || Geometrie::memePoint($objet['centre'], $contrainte['centre']))
                    && (! isset($contrainte['rayon']) || abs(Geometrie::distance($objet['centre'], $objet['point']) - $contrainte['rayon']) <= Geometrie::EPSILON)),
                'Je ne trouve pas '.($libelle ?? 'le cercle demandé'.(isset($contrainte['rayon']) ? ' (rayon de '.Geometrie::ecrireLongueur((float) $contrainte['rayon']).')' : '')).'.',
            ]],
            'point' => [[
                collect($objets)->contains(fn (array $objet): bool => collect(self::points($objet))->contains(fn (array $p): bool => Geometrie::memePoint($p, $contrainte['position']))
                    && $objet['type'] !== 'cercle'),
                'Je ne trouve pas '.($libelle ?? 'le point demandé').'.',
            ]],
            'symetrique' => $this->segmentsAttendus(
                array_map(fn (array $s): array => [
                    Geometrie::symetrique(Geometrie::point($s[0]), Geometrie::point($contrainte['axe'][0]), Geometrie::point($contrainte['axe'][1])),
                    Geometrie::symetrique(Geometrie::point($s[1]), Geometrie::point($contrainte['axe'][0]), Geometrie::point($contrainte['axe'][1])),
                ], $contrainte['segments']),
                $segments,
                'du symétrique',
            ),
            'reproduction' => $this->reproduction($contrainte['segments'], $segments),
        };
    }

    /**
     * Le polygone (parmi ceux tracés) qui réussit le plus de vérifications, et ces vérifications.
     *
     * @param  array<string, mixed>  $contrainte
     * @param  list<array{0: array, 1: array}>  $segments
     * @return array{0: list<array{0: float, 1: float}>|null, 1: list<array{0: bool, 1: string}>}
     */
    private function meilleurPolygone(array $contrainte, array $segments): array
    {
        $n = (int) $contrainte['sommets'];
        $meilleur = [null, []];
        $meilleurScore = -1;

        foreach (Geometrie::polygones($segments, $n) as $sommets) {
            $verifications = [[true, ''], ...$this->verifierPolygone($contrainte, $sommets)];
            $score = count(array_filter($verifications, fn (array $v): bool => $v[0]));

            if ($score > $meilleurScore) {
                [$meilleur, $meilleurScore] = [[$sommets, $verifications], $score];
            }
        }

        if ($meilleur[0] !== null) {
            return $meilleur;
        }

        $nombre = 1 + count(array_filter(['cotes_egaux', 'angles_droits', 'longueurs', 'paralleles', 'passe_par'], fn (string $cle): bool => ! empty($contrainte[$cle])));
        $nom = match ($n) {
            3 => 'triangle', 4 => 'figure fermée à 4 côtés', default => "figure fermée à {$n} côtés",
        };

        return [null, array_fill(0, $nombre, [false, "Je ne trouve pas de {$nom} : vérifie que tous les côtés se rejoignent bien."])];
    }

    /**
     * @param  array<string, mixed>  $contrainte
     * @param  list<array{0: float, 1: float}>  $sommets
     * @return list<array{0: bool, 1: string}>
     */
    private function verifierPolygone(array $contrainte, array $sommets): array
    {
        $n = count($sommets);
        $cotes = Geometrie::cotes($sommets);
        $longueurs = array_map(fn (array $cote): float => Geometrie::distance(...$cote), $cotes);
        $nomCote = fn (int $i): string => Geometrie::lettre($i).Geometrie::lettre(($i + 1) % $n);
        $listeCotes = implode(', ', array_map(fn (int $i): string => $nomCote($i).' = '.Geometrie::ecrireLongueur($longueurs[$i]), array_keys($cotes)));
        $verifications = [];

        if (! empty($contrainte['cotes_egaux'])) {
            $verifications[] = [
                max($longueurs) - min($longueurs) <= Geometrie::EPSILON,
                "Tes côtés n’ont pas tous la même longueur : {$listeCotes}.",
            ];
        }

        if (! empty($contrainte['angles_droits'])) {
            $droits = [];

            foreach ($sommets as $i => $sommet) {
                $droits[$i] = abs(Geometrie::angle($sommet, $sommets[($i - 1 + $n) % $n], $sommets[($i + 1) % $n]) - 90) <= Geometrie::EPSILON_ANGLE;
            }

            if ($contrainte['angles_droits'] === 'tous') {
                $pasDroits = array_keys(array_filter($droits, fn (bool $droit): bool => ! $droit));
                $lettres = array_map(Geometrie::lettre(...), $pasDroits);
                $verifications[] = [
                    $pasDroits === [],
                    count($lettres) === 1
                        ? "Ton angle en {$lettres[0]} n’est pas droit."
                        : 'Tes angles en '.implode(', ', array_slice($lettres, 0, -1)).' et '.end($lettres).' ne sont pas droits.',
                ];
            } else {
                $attendus = (int) $contrainte['angles_droits'];
                $trouves = count(array_filter($droits));
                $verifications[] = [
                    $trouves >= $attendus,
                    "Il faut {$attendus} angle".($attendus > 1 ? 's' : '').' droit'.($attendus > 1 ? 's' : '').", ta figure en a {$trouves}.",
                ];
            }
        }

        if (! empty($contrainte['longueurs'])) {
            $attendues = array_map('floatval', $contrainte['longueurs']);
            $tracees = $longueurs;
            sort($attendues);
            sort($tracees);
            $justes = count($attendues) === count($tracees) && collect($attendues)->every(fn (float $l, int $i): bool => abs($l - $tracees[$i]) <= Geometrie::EPSILON);
            $verifications[] = [
                $justes,
                'Les côtés doivent mesurer '.self::listeLongueurs($attendues).". Les tiens : {$listeCotes}.",
            ];
        }

        if (! empty($contrainte['paralleles']) && $n === 4) {
            $paires = (int) Geometrie::paralleles($cotes[0], $cotes[2]) + (int) Geometrie::paralleles($cotes[1], $cotes[3]);
            $attendues = (int) $contrainte['paralleles'];
            $verifications[] = [
                $paires >= $attendues,
                $attendues === 2 ? 'Les côtés opposés doivent être parallèles deux à deux.' : 'Deux côtés opposés doivent être parallèles.',
            ];
        }

        if (! empty($contrainte['passe_par'])) {
            $verifications[] = [
                collect($contrainte['passe_par'])->every(fn (array $p): bool => collect($sommets)->contains(fn (array $s): bool => Geometrie::memePoint($s, $p))),
                'Ta figure doit partir des points déjà placés.',
            ];
        }

        return $verifications;
    }

    /**
     * @param  list<float>  $longueurs
     */
    private static function listeLongueurs(array $longueurs): string
    {
        $ecrites = array_map(fn (float $l): string => str_replace('.', ',', (string) round($l, 1)), $longueurs);

        return (count($ecrites) > 1 ? implode(', ', array_slice($ecrites, 0, -1)).' et '.end($ecrites) : $ecrites[0]).' carreaux';
    }

    /**
     * @param  array<string, mixed>  $contrainte
     * @param  list<array<string, mixed>>  $objets
     * @param  list<array{0: array, 1: array}>  $segments
     */
    private function ligneTrouvee(array $contrainte, array $objets, array $segments): bool
    {
        $reference = [Geometrie::point($contrainte['a']), Geometrie::point($contrainte['b'])];
        $lignes = [
            ...array_map(fn (array $s): array => [$s, false], $segments),
            ...array_map(fn (array $o): array => [[$o['a'], $o['b']], true], array_values(array_filter($objets, fn (array $o): bool => $o['type'] === 'droite'))),
        ];

        foreach ($lignes as [$ligne, $infinie]) {
            $direction = $contrainte['type'] === 'perpendiculaire' ? Geometrie::perpendiculaires($ligne, $reference) : Geometrie::paralleles($ligne, $reference);

            if (! $direction) {
                continue;
            }

            if ($contrainte['type'] === 'parallele' && Geometrie::distanceADroite($ligne[0], ...$reference) <= Geometrie::EPSILON) {
                continue;
            }

            if (! isset($contrainte['passant_par'])) {
                return true;
            }

            $distance = $infinie
                ? Geometrie::distanceADroite(Geometrie::point($contrainte['passant_par']), ...$ligne)
                : Geometrie::distanceASegment(Geometrie::point($contrainte['passant_par']), ...$ligne);

            if ($distance <= Geometrie::EPSILON) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{0: array, 1: array}>  $attendus
     * @param  list<array{0: array, 1: array}>  $segments
     * @return list<array{0: bool, 1: string}>
     */
    private function segmentsAttendus(array $attendus, array $segments, string $quoi): array
    {
        $manquants = count(array_filter($attendus, fn (array $attendu): bool => ! collect($segments)->contains(fn (array $s): bool => Geometrie::memeSegment($s, $attendu))));
        $message = $manquants === 1 ? "Il manque un segment {$quoi}, ou il n’est pas à la bonne place." : "Il manque {$manquants} segments {$quoi}, ou ils ne sont pas à la bonne place.";

        return array_map(
            fn (array $attendu): array => [collect($segments)->contains(fn (array $s): bool => Geometrie::memeSegment($s, $attendu)), $message],
            $attendus,
        );
    }

    /**
     * La figure de l'enfant est la même que le modèle, à une translation près, sans trait en trop.
     *
     * @param  list<array>  $modele
     * @param  list<array{0: array, 1: array}>  $segments
     * @return list<array{0: bool, 1: string}>
     */
    private function reproduction(array $modele, array $segments): array
    {
        $modele = Geometrie::segments(array_map(fn (array $s): array => ['type' => 'segment', 'a' => $s[0], 'b' => $s[1]], $modele));
        $decaler = function (array $liste): array {
            $points = array_merge(...array_map(fn (array $s): array => [$s[0], $s[1]], $liste));
            $minX = min(array_column($points, 0));
            $minY = min(array_column($points, 1));

            return array_map(fn (array $s): array => [[$s[0][0] - $minX, $s[0][1] - $minY], [$s[1][0] - $minX, $s[1][1] - $minY]], $liste);
        };

        if ($segments === []) {
            return array_fill(0, count($modele), [false, 'Je ne trouve pas ta reproduction de la figure.']);
        }

        $verifications = $this->segmentsAttendus($decaler($modele), $decaler($segments), 'de la figure');

        if (count($segments) > count($modele)) {
            $verifications[] = [false, 'Il y a des traits en trop par rapport au modèle.'];
        }

        return $verifications;
    }
}
