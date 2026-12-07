<?php

use App\Exercises\Geometrie;
use App\Exercises\Types\GeometrieGuidee;

function traceSegment(array $a, array $b): array
{
    return ['type' => 'segment', 'a' => $a, 'b' => $b];
}

/**
 * Segments fermant le polygone de sommets donnés.
 *
 * @param  list<array{0: int, 1: int}>  $sommets
 * @return list<array<string, mixed>>
 */
function traceContour(array $sommets): array
{
    return array_map(fn (int $i): array => traceSegment($sommets[$i], $sommets[($i + 1) % count($sommets)]), array_keys($sommets));
}

describe('carré', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace un carré de 4 carreaux de côté.', 'grille' => ['largeur' => 12, 'hauteur' => 10]];
    $solution = [
        'contraintes' => [['type' => 'polygone', 'sommets' => 4, 'cotes_egaux' => true, 'angles_droits' => 'tous', 'longueurs' => [4, 4, 4, 4]]],
        'exemple' => traceContour([[1, 1], [5, 1], [5, 5], [1, 5]]),
    ];

    it('accepte un carré, tracé dans n’importe quel ordre', function () use ($type, $payload, $solution) {
        $objets = array_reverse(traceContour([[6, 2], [6, 6], [2, 6], [2, 2]]));

        expect($type->grade($payload, $solution, ['objets' => $objets]))->correct->toBeTrue()->score->toBe(1.0);
    });

    it('accepte un côté tracé en deux fois', function () use ($type, $payload, $solution) {
        $objets = [traceSegment([1, 1], [3, 1]), traceSegment([3, 1], [5, 1]), traceSegment([5, 1], [5, 5]), traceSegment([5, 5], [1, 5]), traceSegment([1, 5], [1, 1])];

        expect($type->grade($payload, $solution, ['objets' => $objets]))->correct->toBeTrue();
    });

    it('nomme les côtés d’un rectangle qui n’est pas un carré', function () use ($type, $payload, $solution) {
        $resultat = $type->grade($payload, $solution, ['objets' => traceContour([[1, 1], [5, 1], [5, 4], [1, 4]])]);

        expect($resultat)->correct->toBeFalse()->score->toBe(0.5)
            ->and($resultat->feedback)->toContain('AB = 4 carreaux, BC = 3 carreaux, CD = 4 carreaux, DA = 3 carreaux');
    });

    it('désigne l’angle qui n’est pas droit avec la lettre affichée sur la correction', function () use ($type, $payload, $solution) {
        $objets = traceContour([[1, 1], [5, 1], [6, 5], [2, 5]]);

        expect($type->grade($payload, $solution, ['objets' => $objets])->feedback)->toContain('Tes angles en A, B, C et D ne sont pas droits.')
            ->and(GeometrieGuidee::polygoneRetenu($solution, ['objets' => $objets]))->toBe([[1.0, 1.0], [5.0, 1.0], [6.0, 5.0], [2.0, 5.0]]);
    });

    it('signale une figure qui n’est pas fermée', function () use ($type, $payload, $solution) {
        $objets = [traceSegment([1, 1], [5, 1]), traceSegment([5, 1], [5, 5]), traceSegment([5, 5], [1, 5])];

        expect($type->grade($payload, $solution, ['objets' => $objets]))
            ->score->toBe(0.0)
            ->feedback->toBe('Je ne trouve pas de figure fermée à 4 côtés : vérifie que tous les côtés se rejoignent bien.');
    });
});

it('trouve un triangle rectangle parmi d’autres traits', function () {
    $resultat = (new GeometrieGuidee)->grade(
        ['consigne' => 'Trace un triangle rectangle.', 'grille' => ['largeur' => 10, 'hauteur' => 10]],
        ['contraintes' => [['type' => 'polygone', 'sommets' => 3, 'angles_droits' => 1]], 'exemple' => []],
        ['objets' => [...traceContour([[2, 2], [2, 6], [7, 6]]), traceSegment([8, 1], [9, 3])]],
    );

    expect($resultat->correct)->toBeTrue();
});

it('vérifie une perpendiculaire passant par un point, tracée comme droite ou comme segment', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace la perpendiculaire à (d) passant par A.', 'grille' => ['largeur' => 10, 'hauteur' => 8]];
    $solution = ['contraintes' => [['type' => 'perpendiculaire', 'a' => [1, 2], 'b' => [9, 6], 'passant_par' => [3, 6], 'libelle' => 'la perpendiculaire à (d) passant par A']], 'exemple' => []];

    expect($type->grade($payload, $solution, ['objets' => [['type' => 'droite', 'a' => [3, 6], 'b' => [4, 4]]]]))->correct->toBeTrue()
        ->and($type->grade($payload, $solution, ['objets' => [traceSegment([2, 8], [4, 4])]]))->correct->toBeTrue()
        ->and($type->grade($payload, $solution, ['objets' => [traceSegment([5, 6], [6, 4])]])->feedback)->toBe('Je ne trouve pas la perpendiculaire à (d) passant par A.');
});

it('refuse une parallèle confondue avec la droite de départ', function () {
    $solution = ['contraintes' => [['type' => 'parallele', 'a' => [1, 1], 'b' => [5, 1]]], 'exemple' => []];
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace une parallèle.', 'grille' => ['largeur' => 8, 'hauteur' => 6]];

    expect($type->grade($payload, $solution, ['objets' => [traceSegment([2, 1], [7, 1])]]))->correct->toBeFalse()
        ->and($type->grade($payload, $solution, ['objets' => [traceSegment([2, 3], [7, 3])]]))->correct->toBeTrue();
});

it('vérifie le centre et le rayon d’un cercle', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace le cercle de centre O et de rayon 3 carreaux.', 'grille' => ['largeur' => 10, 'hauteur' => 10]];
    $solution = ['contraintes' => [['type' => 'cercle', 'centre' => [5, 5], 'rayon' => 3]], 'exemple' => []];

    expect($type->grade($payload, $solution, ['objets' => [['type' => 'cercle', 'centre' => [5, 5], 'point' => [5, 8]]]]))->correct->toBeTrue()
        ->and($type->grade($payload, $solution, ['objets' => [['type' => 'cercle', 'centre' => [5, 5], 'point' => [7, 5]]]])->feedback)
        ->toBe('Je ne trouve pas le cercle demandé (rayon de 3 carreaux).');
});

it('compte chaque segment du symétrique', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace le symétrique par rapport à l’axe.', 'grille' => ['largeur' => 12, 'hauteur' => 8]];
    $solution = ['contraintes' => [['type' => 'symetrique', 'axe' => [[6, 0], [6, 8]], 'segments' => [[[2, 2], [4, 2]], [[4, 2], [4, 5]]]]], 'exemple' => []];

    expect($type->grade($payload, $solution, ['objets' => [traceSegment([10, 2], [8, 2]), traceSegment([8, 2], [8, 5])]]))->correct->toBeTrue()
        ->and($type->grade($payload, $solution, ['objets' => [traceSegment([10, 2], [8, 2]), traceSegment([8, 2], [8, 6])]]))
        ->score->toBe(0.5)
        ->feedback->toBe('Il manque un segment du symétrique, ou il n’est pas à la bonne place.');
});

it('reconnaît une reproduction à un autre endroit, sans trait en trop', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Reproduis la figure.', 'grille' => ['largeur' => 16, 'hauteur' => 8]];
    $solution = ['contraintes' => [['type' => 'reproduction', 'segments' => [[[1, 1], [4, 1]], [[4, 1], [4, 3]], [[4, 3], [1, 1]]]]], 'exemple' => []];
    $copie = [traceSegment([9, 4], [12, 4]), traceSegment([12, 4], [12, 6]), traceSegment([12, 6], [9, 4])];

    expect($type->grade($payload, $solution, ['objets' => $copie]))->correct->toBeTrue()
        ->and($type->grade($payload, $solution, ['objets' => [...$copie, traceSegment([13, 1], [14, 1])]]))
        ->correct->toBeFalse()
        ->feedback->toContain('Il y a des traits en trop');
});

it('vérifie à l’import que l’exemple respecte les contraintes, tient dans la grille et que les outils suffisent', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace un carré.', 'grille' => ['largeur' => 8, 'hauteur' => 8], 'outils' => ['segment', 'regle']];
    $contraintes = [['type' => 'polygone', 'sommets' => 4, 'cotes_egaux' => true, 'angles_droits' => 'tous']];

    expect($type->coherence($payload, ['contraintes' => $contraintes, 'exemple' => traceContour([[1, 1], [4, 1], [4, 4], [1, 4]])]))->toBe([])
        ->and($type->coherence($payload, ['contraintes' => $contraintes, 'exemple' => traceContour([[1, 1], [5, 1], [5, 4], [1, 4]])])[0])
        ->toStartWith('L’exemple de solution ne respecte pas les contraintes : Tes côtés n’ont pas tous la même longueur')
        ->and($type->coherence($payload, ['contraintes' => $contraintes, 'exemple' => traceContour([[1, 1], [9, 1], [9, 9], [1, 9]])]))
        ->toContain('Exemple, objet 1 : point hors du quadrillage ou mal écrit.')
        ->and($type->coherence($payload, ['contraintes' => [['type' => 'cercle', 'rayon' => 2]], 'exemple' => [['type' => 'cercle', 'centre' => [4, 4], 'point' => [4, 6]]]]))
        ->toBe(['Contrainte 1 : il faut l’outil cercle.']);
});

it('ignore les objets mal formés et résume la réponse pour le parent', function () {
    $type = new GeometrieGuidee;
    $payload = ['consigne' => 'Trace.', 'grille' => ['largeur' => 8, 'hauteur' => 8]];
    $objets = [traceSegment([1, 1], [2, 2]), traceSegment([2, 2], [3, 1]), ['type' => 'cercle', 'centre' => [4, 4], 'point' => [4, 6]], ['type' => 'segment', 'a' => 'x']];

    expect($type->estRepondu($payload, ['objets' => [['type' => 'point']]]))->toBeFalse()
        ->and($type->estRepondu($payload, ['objets' => $objets]))->toBeTrue()
        ->and($type->reponseLisible($payload, ['objets' => $objets]))->toBe('2 segments, 1 cercle');
});

it('écrit les longueurs comme on les lit sur le quadrillage', function () {
    expect(Geometrie::ecrireLongueur(1.0))->toBe('1 carreau')
        ->and(Geometrie::ecrireLongueur(4.0))->toBe('4 carreaux')
        ->and(Geometrie::ecrireLongueur(sqrt(32)))->toBe('environ 5,7 carreaux');
});
