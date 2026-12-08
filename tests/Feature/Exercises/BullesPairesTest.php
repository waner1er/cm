<?php

use App\Exercises\RegistreTypes;
use App\Exercises\Types\Bulles;
use App\Exercises\Types\Paires;

describe('bulles', function () {
    $type = new Bulles;
    $payload = ['consigne' => 'Touche tous les verbes.', 'bulles' => ['chanter', 'maison', 'courir', 'rouge', 'finir']];
    $solution = ['bonnes' => [0, 2, 4]];

    it('accepte toutes les bonnes bulles, dans n’importe quel ordre', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['choisies' => ['4', '0', '2']]))->correct->toBeTrue()->score->toBe(1.0);
    });

    it('retire une bulle touchée à tort et nomme les oubliées', function () use ($type, $payload, $solution) {
        $resultat = $type->grade($payload, $solution, ['choisies' => [0, 1, 2]]);

        expect($resultat)->score->toBe(1 / 3)
            ->and($resultat->feedback)->toBe('Il fallait aussi toucher « finir ». « maison » ne convient pas.');
    });

    it('ne descend pas sous zéro', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['choisies' => [1, 3]])->score)->toBe(0.0);
    });

    it('refuse un lot sans piège ou dont la bonne bulle n’existe pas', function () use ($payload) {
        $registre = new RegistreTypes;

        expect($registre->valider('bulles', $payload, ['bonnes' => [0, 1, 2, 3, 4]]))->toContain('Toutes les bulles sont bonnes : il faut au moins un piège.')
            ->and($registre->valider('bulles', $payload, ['bonnes' => [7]]))->toContain("La bonne bulle n° 7 n'existe pas.");
    });
});

describe('paires', function () {
    $type = new Paires;
    $payload = ['consigne' => 'Retrouve les paires.', 'paires' => [['cat', 'chat'], ['dog', 'chien'], ['bird', 'oiseau']]];

    it('attend que toutes les paires soient trouvées', function () use ($type, $payload) {
        expect($type->estRepondu($payload, []))->toBeFalse()
            ->and($type->estRepondu($payload, ['coups' => 2]))->toBeFalse()
            ->and($type->estRepondu($payload, ['coups' => 5]))->toBeTrue();
    });

    it('compte les coups dans le retour', function () use ($type, $payload) {
        expect($type->grade($payload, [], ['coups' => 4]))->correct->toBeTrue()
            ->feedback->toBe('Les 3 paires en 4 coups. Quelle mémoire !');
    });

    it('refuse deux cartes identiques', function () use ($payload) {
        expect((new RegistreTypes)->valider('paires', [...$payload, 'paires' => [['cat', 'chat'], ['Chat', 'cat'], ['a', 'b']]], []))
            ->toBe(['Deux cartes portent le même texte : chaque carte doit être unique.']);
    });
});
