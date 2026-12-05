<?php

use App\Exercises\RegistreTypes;

beforeEach(function () {
    $this->registre = app(RegistreTypes::class);
});

it('accepte un exercice bien formé pour chaque type', function (string $type, array $payload, array $solution) {
    expect($this->registre->valider($type, $payload, $solution))->toBe([]);
})->with([
    'qcm' => ['qcm', ['question' => '7 × 8 ?', 'choix' => ['54', '56']], ['index' => 1]],
    'vrai_faux' => ['vrai_faux', ['affirmation' => 'Le Soleil est une étoile.'], ['valeur' => true]],
    'saisie_courte' => ['saisie_courte', ['question' => '3 m = … cm', 'unite' => 'cm'], ['reponses' => ['300']]],
    'texte_a_trous' => ['texte_a_trous', ['texte' => 'Il ___ beau.', 'choix' => [['fait', 'fais']]], ['trous' => [['fait']]]],
]);

it('rejette un exercice mal formé', function (string $type, array $payload, array $solution, string $erreur) {
    expect(implode(' ', $this->registre->valider($type, $payload, $solution)))->toContain($erreur);
})->with([
    'type inconnu' => ['dessin_magique', [], [], 'inconnu'],
    'qcm sans choix' => ['qcm', ['question' => '?'], ['index' => 0], 'payload.choix'],
    'qcm : bonne réponse hors choix' => ['qcm', ['question' => '?', 'choix' => ['a', 'b']], ['index' => 2], 'ne fait pas partie des choix'],
    'trous : nombre incohérent' => ['texte_a_trous', ['texte' => 'Il ___ et ___.'], ['trous' => [['fait']]], '2 trou(s)'],
    'trous : solution absente des choix' => ['texte_a_trous', ['texte' => 'Il ___.', 'choix' => [['fais', 'fait']]], ['trous' => [['faisait']]], 'faisait'],
]);

it('recalcule les énoncés qui sont un calcul simple', function (string $type, array $payload, array $solution, array $erreurs) {
    expect($this->registre->valider($type, $payload, $solution))->toBe($erreurs);
})->with([
    'qcm juste' => ['qcm', ['question' => 'Combien font 7 × 8 ?', 'choix' => ['54', '56']], ['index' => 1], []],
    'qcm faux' => ['qcm', ['question' => 'Combien font 7 × 8 ?', 'choix' => ['54', '56']], ['index' => 0], ['Calcul : le résultat est 56, pas 54.']],
    'saisie décimale juste' => ['saisie_courte', ['question' => '12,5 + 3 = …'], ['reponses' => ['15,5']], []],
    'saisie fausse' => ['saisie_courte', ['question' => 'Calcule : 100 − 37'], ['reponses' => ['73']], ['Calcul : le résultat est 63, pas 73.']],
    'division' => ['saisie_courte', ['question' => '100 ÷ 8 = …'], ['reponses' => ['12,5']], []],
    'milliers séparés par une espace insécable' => ['saisie_courte', ['question' => "Calcule : 1\u{202F}247 + 386"], ['reponses' => ['1 643']], ['Calcul : le résultat est 1633, pas 1 643.']],
    'énoncé qui n’est pas un calcul' => ['saisie_courte', ['question' => 'Léa a 3 billes et en gagne 4. Combien en a-t-elle ?'], ['reponses' => ['8']], []],
]);
