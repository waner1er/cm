<?php

use App\Exercises\Normaliseur;
use App\Exercises\Types\Qcm;
use App\Exercises\Types\SaisieCourte;
use App\Exercises\Types\TexteATrous;
use App\Exercises\Types\VraiFaux;

describe('qcm', function () {
    $payload = ['question' => 'Combien font 7 × 8 ?', 'choix' => ['54', '56', '64']];
    $solution = ['index' => 1];

    it('accepte la bonne réponse', function () use ($payload, $solution) {
        expect((new Qcm)->grade($payload, $solution, ['index' => 1]))
            ->correct->toBeTrue()
            ->score->toBe(1.0);
    });

    it('refuse une mauvaise réponse et donne la bonne', function () use ($payload, $solution) {
        expect((new Qcm)->grade($payload, $solution, ['index' => '2']))
            ->correct->toBeFalse()
            ->feedback->toContain('56');
    });

    it('ne considère pas un choix hors liste comme une réponse', function () use ($payload) {
        expect((new Qcm)->estRepondu($payload, ['index' => 5]))->toBeFalse()
            ->and((new Qcm)->estRepondu($payload, []))->toBeFalse()
            ->and((new Qcm)->estRepondu($payload, ['index' => 0]))->toBeTrue();
    });
});

describe('vrai_faux', function () {
    it('corrige vrai et faux, y compris envoyés en texte', function () {
        $type = new VraiFaux;
        $payload = ['affirmation' => 'La Lune produit sa propre lumière.'];

        expect($type->grade($payload, ['valeur' => false], ['valeur' => false])->correct)->toBeTrue()
            ->and($type->grade($payload, ['valeur' => false], ['valeur' => '0'])->correct)->toBeTrue()
            ->and($type->grade($payload, ['valeur' => false], ['valeur' => true])->feedback)->toBe('C’était faux.');
    });
});

describe('saisie_courte', function () {
    $type = new SaisieCourte;

    it('tolère la casse, les espaces et la ponctuation finale', function () use ($type) {
        expect($type->grade(['question' => 'Capitale ?'], ['reponses' => ['Paris']], ['texte' => '  paris. '])->correct)->toBeTrue();
    });

    it('compare les nombres quelle que soit l’écriture', function (string $saisie) use ($type) {
        expect($type->grade(['question' => '?'], ['reponses' => ['12500,5']], ['texte' => $saisie])->correct)->toBeTrue();
    })->with(['12 500,5', '12500.5', '12500,50', "12\u{202F}500,5"]);

    it('respecte les accents par défaut, sauf règle contraire', function () use ($type) {
        expect($type->grade(['question' => '?'], ['reponses' => ['élève']], ['texte' => 'eleve'])->correct)->toBeFalse()
            ->and($type->grade(['question' => '?'], ['reponses' => ['élève'], 'ignorer_accents' => true], ['texte' => 'eleve'])->correct)->toBeTrue();
    });

    it('accepte plusieurs réponses et rappelle l’unité', function () use ($type) {
        $solution = ['reponses' => ['350', 'trois cent cinquante']];

        expect($type->grade(['question' => '?', 'unite' => 'cm'], $solution, ['texte' => 'Trois cent cinquante'])->correct)->toBeTrue()
            ->and($type->grade(['question' => '?', 'unite' => 'cm'], $solution, ['texte' => '35'])->feedback)->toBe('La réponse attendue était : 350 cm.');
    });
});

describe('texte_a_trous', function () {
    $type = new TexteATrous;
    $payload = ['texte' => 'Les enfants ___ dans la cour et le chien ___.'];
    $solution = ['trous' => [['jouent'], ['aboie']]];

    it('donne tous les points quand tous les trous sont justes', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['trous' => ['jouent', 'Aboie']]))
            ->correct->toBeTrue()
            ->score->toBe(1.0);
    });

    it('donne un score partiel', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['trous' => ['joue', 'aboie']]))
            ->correct->toBeFalse()
            ->score->toBe(0.5)
            ->feedback->toContain('1 sur 2');
    });

    it('exige que chaque trou soit rempli', function () use ($type, $payload) {
        expect($type->estRepondu($payload, ['trous' => ['jouent', ' ']]))->toBeFalse()
            ->and($type->estRepondu($payload, ['trous' => ['jouent', 'aboie']]))->toBeTrue();
    });
});

it('ne confond pas un nombre et un mot proche', function () {
    expect(Normaliseur::correspond('1 000', ['1000']))->toBeTrue()
        ->and(Normaliseur::correspond('100', ['1000']))->toBeFalse()
        ->and(Normaliseur::correspond('mille', ['1000']))->toBeFalse();
});
