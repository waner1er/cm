<?php

use App\Support\Humeur;

it('choisit l’humeur du hamster pendant la question', function (array $scores, bool $indice, bool $manquante, Humeur $attendue) {
    expect(Humeur::pourSeance($scores, corrige: false, indiceAffiche: $indice, reponseManquante: $manquante))->toBe($attendue);
})->with([
    'début de séance' => [[], false, false, Humeur::Neutre],
    'indice affiché' => [[1.0], true, false, Humeur::Reflexion],
    'validé sans répondre' => [[], true, true, Humeur::Surprise],
    'après deux erreurs de suite' => [[1.0, 0.0, 0.0], false, false, Humeur::Calme],
    'après une seule erreur' => [[1.0, 0.0], false, false, Humeur::Neutre],
]);

it('choisit l’humeur du hamster après la correction', function (array $scores, bool $dernier, Humeur $attendue) {
    expect(Humeur::pourSeance($scores, corrige: true, dernier: $dernier))->toBe($attendue);
})->with([
    'juste' => [[0.0, 1.0], false, Humeur::Succes],
    'trois justes de suite' => [[0.0, 1.0, 1.0, 1.0], false, Humeur::Celebration],
    'fin de séance très réussie' => [[1.0, 1.0, 1.0, 0.5, 1.0], true, Humeur::Celebration],
    'à moitié juste' => [[1.0, 0.5], false, Humeur::Encouragement],
    'première erreur' => [[1.0, 0.0], false, Humeur::Erreur],
    'deuxième erreur de suite' => [[1.0, 0.0, 0.0], false, Humeur::Deception],
    'troisième erreur de suite' => [[0.0, 0.0, 0.0], false, Humeur::Stress],
    'dernière réponse fausse, séance sous la moyenne' => [[0.0, 1.0, 0.0], true, Humeur::GameOver],
    'dernière réponse fausse, séance réussie' => [[1.0, 1.0, 0.0], true, Humeur::Erreur],
]);

it('choisit l’humeur du hamster sur le bilan, sans jamais le mettre K.O.', function (int $justes, int $total, Humeur $attendue) {
    expect(Humeur::pourBilan($justes, $total))->toBe($attendue);
})->with([
    'sans faute' => [5, 5, Humeur::Celebration],
    'presque tout juste' => [4, 5, Humeur::Succes],
    'à moitié' => [2, 5, Humeur::Encouragement],
    'difficile' => [1, 5, Humeur::Calme],
    'séance vide' => [0, 0, Humeur::Calme],
]);

it('choisit l’humeur du hamster sur l’écran de progression', function (int $seances, int $progres, Humeur $attendue) {
    expect(Humeur::pourProgression($seances, $progres))->toBe($attendue);
})->with([
    'des notions ont progressé' => [3, 2, Humeur::Celebration],
    'des séances sans progrès visible' => [2, 0, Humeur::Encouragement],
    'aucune séance cette semaine' => [0, 0, Humeur::Attente],
]);

it('a une bande d’animation pour chaque humeur', function () {
    foreach (Humeur::cases() as $humeur) {
        expect(dirname(__DIR__, 3)."/public/images/hamster/{$humeur->value}.webp")->toBeFile();
    }
});
