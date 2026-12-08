<?php

use App\Exercises\RegistreTypes;
use App\Exercises\Types\CarreMagique;
use App\Exercises\Types\CompteEstBon;
use App\Exercises\Types\Horloge;
use App\Exercises\Types\Lettres;
use App\Exercises\Types\Monnaie;
use App\Exercises\Types\Pyramide;
use App\Exercises\Types\Tablette;

describe('lettres', function () {
    $payload = ['consigne' => 'Écris le mot.', 'lettres' => ['t', 'a', 'c', 'h']];

    it('accepte le mot sans tenir compte des majuscules', function () use ($payload) {
        expect((new Lettres)->grade($payload, ['mot' => 'chat'], ['mot' => 'CHAT']))->correct->toBeTrue()
            ->and((new Lettres)->grade($payload, ['mot' => 'chat'], ['mot' => 'tach']))->correct->toBeFalse();
    });

    it('refuse des lettres qui ne forment pas le mot', function () use ($payload) {
        expect((new RegistreTypes)->valider('lettres', $payload, ['mot' => 'chien']))->toBe(['Les lettres ne permettent pas d’écrire « chien ».']);
    });
});

describe('monnaie', function () {
    $payload = ['consigne' => 'Paie 3,50 €.', 'mode' => 'payer', 'prix' => 350, 'pieces' => [10, 20, 50, 100, 200], 'max_pieces' => 3];

    it('accepte le bon montant et pénalise trop de pièces', function () use ($payload) {
        $type = new Monnaie;

        expect($type->grade($payload, ['montant' => 350], ['pieces' => [200, 100, 50]]))->correct->toBeTrue()
            ->and($type->grade($payload, ['montant' => 350], ['pieces' => [100, 100, 100, 50]])->score)->toBe(0.5)
            ->and($type->grade($payload, ['montant' => 350], ['pieces' => [200, 100]])->feedback)->toBe("Tu as posé 3\u{A0}€, il fallait 3,50\u{A0}€.");
    });
});

describe('horloge', function () {
    it('accepte l’heure du matin comme celle de l’après-midi', function () {
        $payload = ['consigne' => 'Règle 7 h 05.', 'mode' => 'regler', 'pas' => 5];

        expect((new Horloge)->grade($payload, ['heure' => '07:05'], ['heure' => '19:05']))->correct->toBeTrue()
            ->and((new Horloge)->grade($payload, ['heure' => '07:05'], ['heure' => '07:10']))->correct->toBeFalse();
    });
});

describe('tablette', function () {
    it('compte les parts coloriées, où qu’elles soient', function () {
        $payload = ['consigne' => 'Colorie 3/4.', 'forme' => 'rectangle', 'lignes' => 2, 'colonnes' => 4];
        $solution = ['numerateur' => 3, 'denominateur' => 4];

        expect((new Tablette)->grade($payload, $solution, ['cases' => [7, 0, 3, 4, 1, 2]]))->correct->toBeTrue()
            ->and((new Tablette)->grade($payload, $solution, ['cases' => [0, 1]])->feedback)->toBe('Tu as colorié 2 parts ; il fallait en colorier 6 sur 8.');
    });
});

describe('carré magique', function () {
    $payload = ['consigne' => 'Complète.', 'grille' => [2, 7, 6, 9, null, 1, 4, 3, null]];
    $solution = ['grille' => [2, 7, 6, 9, 5, 1, 4, 3, 8]];

    it('accepte la grille magique et note les cases justes sinon', function () use ($payload, $solution) {
        expect((new CarreMagique)->grade($payload, $solution, ['cases' => ['4' => '5', '8' => '8']]))->correct->toBeTrue()
            ->and((new CarreMagique)->grade($payload, $solution, ['cases' => ['4' => '5', '8' => '9']])->score)->toBe(0.5);
    });

    it('refuse une solution qui n’est pas magique', function () use ($payload) {
        expect((new RegistreTypes)->valider('carre_magique', $payload, ['grille' => [2, 7, 6, 9, 5, 1, 4, 3, 9]]))->not->toBe([]);
    });
});

describe('pyramide', function () {
    $payload = ['consigne' => 'Complète.', 'etages' => [[3, 5, null], [null, 9], [null]]];
    $solution = ['etages' => [[3, 5, 4], [8, 9], [17]]];

    it('donne une note partielle selon les briques justes', function () use ($payload, $solution) {
        expect((new Pyramide)->grade($payload, $solution, ['cases' => ['0-2' => 4, '1-0' => 8, '2-0' => 17]]))->correct->toBeTrue()
            ->and((new Pyramide)->grade($payload, $solution, ['cases' => ['0-2' => 4, '1-0' => 8, '2-0' => 16]])->score)->toBe(2 / 3);
    });

    it('refuse une pyramide dont les sommes sont fausses', function () use ($payload) {
        expect((new RegistreTypes)->valider('pyramide', $payload, ['etages' => [[3, 5, 4], [8, 9], [18]]]))->not->toBe([]);
    });
});

describe('le compte est bon', function () {
    $payload = ['consigne' => 'Trouve 30.', 'nombres' => [2, 5, 10, 3], 'cible' => 30];
    $solution = ['etapes' => [[10, '×', 3]]];

    it('accepte tout chemin qui atteint la cible', function () use ($payload, $solution) {
        expect((new CompteEstBon)->grade($payload, $solution, ['etapes' => [[2, '+', 3], [5, '×', 5], [25, '+', 5]]]))->correct->toBeFalse()
            ->and((new CompteEstBon)->grade($payload, $solution, ['etapes' => [[5, '×', 2], [10, '×', 3]]]))->correct->toBeTrue()
            ->and((new CompteEstBon)->grade($payload, $solution, ['etapes' => [[10, '×', 3]]]))->correct->toBeTrue();
    });

    it('refuse un calcul qui réutilise un nombre absent ou ne tombe pas juste', function () use ($payload, $solution) {
        expect((new CompteEstBon)->grade($payload, $solution, ['etapes' => [[15, '×', 2]]]))->correct->toBeFalse()
            ->and((new CompteEstBon)->grade($payload, $solution, ['etapes' => [[10, ':', 3]]]))->correct->toBeFalse();
    });
});
