<?php

use App\Exercises\FondsSvg;
use App\Exercises\RegistreTypes;
use App\Exercises\Types\CarteZones;

it('lit les zones d’un fond de carte avec leur nom et la position de l’étiquette', function () {
    $fond = FondsSvg::lire('maps', 'france-regions');

    expect($fond['zones'])->toHaveCount(13)
        ->and($fond['zones']['corse']['nom'])->toBe('la Corse')
        ->and($fond['titre'])->toBe('Carte de France : les régions')
        ->and(FondsSvg::disponibles('maps'))->toContain('monde-continents', 'monde-oceans', 'monde-regions', 'france-regions');
});

it('corrige la zone touchée et nomme les deux zones quand c’est faux', function () {
    $type = new CarteZones;
    $payload = ['consigne' => 'Touche l’océan Indien.', 'carte' => 'monde-oceans', 'mode' => 'cliquer'];
    $solution = ['zone' => 'indien'];

    expect($type->grade($payload, $solution, ['zone' => 'indien'])->correct)->toBeTrue()
        ->and($type->grade($payload, $solution, ['zone' => 'pacifique'])->feedback)
        ->toBe('Tu as touché l’océan Pacifique. L’océan Indien est ici, en vert.')
        ->and($type->reponseLisible($payload, ['zone' => 'pacifique']))->toBe('l’océan Pacifique');
});

it('n’accepte comme réponse qu’une zone active, et une seule étiquette par zone', function () {
    $type = new CarteZones;
    $cliquer = ['consigne' => 'Touche la Bretagne.', 'carte' => 'france-regions', 'mode' => 'cliquer', 'zones' => ['bretagne', 'normandie', 'corse']];
    $etiquettes = ['consigne' => 'Place.', 'carte' => 'monde-continents', 'mode' => 'etiquettes', 'etiquettes' => ['Afrique', 'Asie']];

    expect($type->estRepondu($cliquer, ['zone' => 'normandie']))->toBeTrue()
        ->and($type->estRepondu($cliquer, ['zone' => 'occitanie']))->toBeFalse()
        ->and($type->estRepondu($etiquettes, ['placements' => ['afrique', 'asie']]))->toBeTrue()
        ->and($type->estRepondu($etiquettes, ['placements' => ['afrique', 'afrique']]))->toBeFalse()
        ->and($type->estRepondu($etiquettes, ['placements' => ['afrique']]))->toBeFalse();
});

it('vérifie à l’import le fond, les zones et la solution', function () {
    $registre = new RegistreTypes;
    $base = ['consigne' => 'Place.', 'carte' => 'monde-continents', 'mode' => 'etiquettes', 'etiquettes' => ['Afrique', 'Asie']];

    expect($registre->valider('carte_zones', $base, ['zones' => ['afrique', 'asie']]))->toBe([])
        ->and($registre->valider('carte_zones', [...$base, 'carte' => 'lune'], ['zones' => ['afrique', 'asie']]))->not->toBe([])
        ->and($registre->valider('carte_zones', $base, ['zones' => ['afrique']]))->toBe(['Il faut une zone pour chacune des 2 étiquettes.'])
        ->and($registre->valider('carte_zones', [...$base, 'zones' => ['afrique', 'europe']], ['zones' => ['afrique', 'asie']]))
        ->toBe(['La réponse « asie » n’est pas une zone active de ce fond.'])
        ->and($registre->valider('carte_zones', ['consigne' => 'Touche.', 'carte' => 'monde-continents', 'mode' => 'cliquer'], ['zone' => 'atlantide']))
        ->toBe(['La réponse « atlantide » n’est pas une zone active de ce fond.']);
});

it('trouve dans chaque fond des zones nommées, avec l’étiquette dans le dessin', function (string $dossier, string $nom) {
    $fond = FondsSvg::lire($dossier, $nom);

    expect($fond['zones'])->not->toBeEmpty();

    foreach ($fond['zones'] as $zone) {
        expect($zone['nom'])->not->toBeEmpty()
            ->and($zone['x'])->toBeBetween(0, $fond['largeur'])
            ->and($zone['y'])->toBeBetween(0, $fond['hauteur']);
    }
})->with(array_map(
    fn (string $fichier): array => [basename(dirname($fichier)), basename($fichier, '.svg')],
    glob(dirname(__DIR__, 3).'/resources/svg/{maps,schemas}/*.svg', GLOB_BRACE),
));

it('légende un schéma avec le même moteur que les cartes', function () {
    $registre = new RegistreTypes;
    $payload = ['consigne' => 'Légende le circuit.', 'schema' => 'circuit-electrique', 'mode' => 'etiquettes', 'etiquettes' => ['Pile', 'Ampoule']];
    $solution = ['zones' => ['pile', 'ampoule']];

    expect($registre->valider('schema_a_legender', $payload, $solution))->toBe([])
        ->and($registre->valider('schema_a_legender', [...$payload, 'schema' => 'monde-continents'], $solution))->not->toBe([])
        ->and($registre->get('schema_a_legender')->grade($payload, $solution, ['placements' => ['ampoule', 'pile']])->feedback)
        ->toBe('0 sur 2. « Pile » et « Ampoule » ne sont pas à la bonne place. Regarde la correction.')
        ->and($registre->get('schema_a_legender')->reponseLisible($payload, ['placements' => ['pile', null]]))
        ->toBe('Pile → la pile · Ampoule → …');
});
