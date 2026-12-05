<?php

use App\Progression\MasteryCalculator;
use App\Progression\Palier;

/**
 * @return list<array{score: float, indice: bool}>
 */
function tentatives(int $nombre, float $score = 1.0, bool $indice = false): array
{
    return array_fill(0, $nombre, ['score' => $score, 'indice' => $indice]);
}

it('calcule le score de maîtrise sur les dernières tentatives', function (array $tentatives, int $attendu) {
    expect((new MasteryCalculator)->score($tentatives))->toBe($attendu);
})->with([
    'aucune tentative' => [[], 0],
    'une séance de 10 sans faute ne suffit pas à maîtriser' => [tentatives(10), 74],
    'deux séances sans faute' => [tentatives(20), 100],
    'au-delà de la fenêtre, les anciennes erreurs ne comptent plus' => [[...tentatives(20), ...tentatives(5, 0.0)], 100],
    'une erreur récente pèse plus' => [[['score' => 0.0, 'indice' => false], ...tentatives(19)], 90],
    'une erreur ancienne pèse peu' => [[...tentatives(19), ['score' => 0.0, 'indice' => false]], 100],
    'score partiel' => [tentatives(20, 0.5), 50],
    'l’indice réduit la réussite' => [tentatives(20, 1.0, true), 70],
]);

it('déduit le palier du score', function (int $score, Palier $palier) {
    expect(Palier::depuisScore($score))->toBe($palier);
})->with([
    [0, Palier::Decouverte],
    [39, Palier::Decouverte],
    [40, Palier::EnCours],
    [69, Palier::EnCours],
    [70, Palier::Acquis],
    [89, Palier::Acquis],
    [90, Palier::Maitrise],
    [100, Palier::Maitrise],
]);

it('propose une difficulté adaptée au palier', function (Palier $palier, int $difficulte) {
    expect($palier->difficulte())->toBe($difficulte);
})->with([
    [Palier::Decouverte, 1],
    [Palier::EnCours, 2],
    [Palier::Acquis, 3],
    [Palier::Maitrise, 3],
]);
