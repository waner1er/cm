<?php

use App\Exercises\Programme;
use App\Exercises\RegistreTypes;
use App\Exercises\Types\Programmation;

function bloc(string $bloc): array
{
    return ['bloc' => $bloc];
}

function repeter(int $fois, string ...$blocs): array
{
    return ['bloc' => 'repeter', 'fois' => $fois, 'corps' => array_map(bloc(...), $blocs)];
}

describe('construire', function () {
    $type = new Programmation;
    $payload = [
        'consigne' => 'Ramasse les graines.',
        'mode' => 'construire',
        'grille' => ['largeur' => 5, 'hauteur' => 4, 'murs' => [[2, 1]], 'graines' => [[2, 0], [4, 0]], 'arrivee' => [4, 2]],
        'depart' => ['x' => 0, 'y' => 0, 'direction' => 'droite'],
        'blocs' => ['avancer', 'tourner_droite', 'repeter'],
        'max_blocs' => 5,
    ];
    $solution = ['programme' => [repeter(4, 'avancer'), bloc('tourner_droite'), repeter(2, 'avancer')]];

    it('accepte un programme qui ramasse tout et s’arrête sur l’arrivée', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, $solution))->correct->toBeTrue()->score->toBe(1.0);
    });

    it('donne la moitié des points à un programme juste mais trop long', function () use ($type, $payload, $solution) {
        $long = ['programme' => [...array_fill(0, 4, bloc('avancer')), bloc('tourner_droite'), bloc('avancer'), bloc('avancer')]];
        $resultat = $type->grade($payload, $solution, $long);

        expect($resultat)->correct->toBeFalse()->score->toBe(0.5)
            ->and($resultat->feedback)->toContain('7 blocs')->toContain('5 blocs au plus');
    });

    it('arrête le hamster contre un mur et compte les graines ramassées', function () use ($type, $payload, $solution) {
        $resultat = $type->grade($payload, $solution, ['programme' => [repeter(2, 'avancer'), bloc('tourner_droite'), bloc('avancer')]]);

        expect($resultat)->score->toBe(0.25)
            ->and($resultat->feedback)->toBe('Le hamster se cogne après 2 pas. Il manque 1 graine.');
    });

    it('signale un arrêt hors de l’arrivée', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['programme' => [repeter(4, 'avancer'), bloc('tourner_droite'), bloc('avancer')]])->feedback)
            ->toBe('Il s’arrête en E2 au lieu de E3.');
    });

    it('ignore les blocs absents de la palette et les boucles vides', function () use ($type, $payload) {
        $programme = ['programme' => [bloc('droite'), ['bloc' => 'repeter', 'fois' => 3, 'corps' => []], bloc('avancer')]];

        expect(Programmation::programmeDeLaPalette($payload, $programme))->toBe([bloc('avancer')])
            ->and($type->estRepondu($payload, ['programme' => [bloc('droite')]]))->toBeFalse();
    });

    it('refuse un lot dont la solution n’atteint pas le but ou dépasse la limite', function () use ($payload, $solution) {
        $registre = new RegistreTypes;

        expect($registre->valider('programmation', $payload, $solution))->toBe([])
            ->and($registre->valider('programmation', $payload, ['programme' => [repeter(4, 'avancer')]]))
            ->toContain('Le programme de la solution ne mène pas le hamster au but.')
            ->and($registre->valider('programmation', [...$payload, 'max_blocs' => 3], $solution))
            ->toContain('La solution dépasse le nombre de blocs autorisé (5 > 3).')
            ->and($registre->valider('programmation', [...$payload, 'blocs' => ['avancer', 'tourner_droite']], $solution))
            ->toContain('La solution utilise des blocs absents de la palette : repeter.');
    });
});

describe('prédire', function () {
    $type = new Programmation;
    $payload = [
        'consigne' => 'Où s’arrête le hamster ?',
        'mode' => 'predire',
        'grille' => ['largeur' => 4, 'hauteur' => 4],
        'depart' => ['x' => 0, 'y' => 3, 'direction' => 'haut'],
        'programme' => [repeter(2, 'avancer', 'tourner_droite', 'avancer', 'tourner_gauche')],
    ];

    it('corrige la case touchée et nomme la bonne', function () use ($type, $payload) {
        expect($type->grade($payload, ['case' => [2, 1]], ['case' => [2, 1]]))->correct->toBeTrue()
            ->and($type->grade($payload, ['case' => [2, 1]], ['case' => [1, 1]])->feedback)->toBe('Le hamster s’arrête en C2.');
    });

    it('vérifie la case de la solution en exécutant le programme', function () use ($payload) {
        $registre = new RegistreTypes;

        expect($registre->valider('programmation', $payload, ['case' => [2, 1]]))->toBe([])
            ->and($registre->valider('programmation', $payload, ['case' => [1, 1]]))->toBe(['Le hamster s’arrête en C2, pas en B2.']);
    });
});

it('lit un programme en clair pour le parent', function () {
    expect(Programme::lisible([bloc('avancer'), repeter(3, 'haut', 'droite')]))
        ->toBe('avancer, répéter 3 fois [aller en haut, aller à droite]');
});
