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
    'classement par catégories' => ['classement', ['consigne' => 'Range.', 'elements' => ['chat', 'courir'], 'categories' => ['Noms', 'Verbes']], ['affectation' => [0, 1]]],
    'classement dans l’ordre' => ['classement', ['consigne' => 'Range.', 'elements' => ['2', '1', '3']], ['ordre' => [1, 0, 2]]],
    'droite graduée' => ['droite_graduee', ['consigne' => 'Place 3/4.', 'min' => 0, 'max' => 2, 'pas' => 0.25], ['valeur' => 0.75]],
    'frise chronologique' => ['droite_graduee', ['consigne' => 'Place 1492.', 'min' => 400, 'max' => 1800, 'pas' => 100, 'precision' => 1, 'periodes' => [['nom' => 'Moyen Âge', 'debut' => 476, 'fin' => 1492], ['nom' => 'Temps modernes', 'debut' => 1492, 'fin' => 1789]]], ['valeur' => 1492]],
    'droite graduée à lire' => ['droite_graduee', ['consigne' => 'Lis.', 'min' => 1400, 'max' => 1600, 'pas' => 20, 'mode' => 'lire', 'point' => 1500], ['reponses' => ['1500']]],
    'opération posée' => ['calcul_pose', ['operation' => 'soustraction', 'operandes' => ['12,5', '3,75']], ['resultat' => '8,75']],
    'tableau de conjugaison' => ['conjugaison_tableau', ['verbe' => 'avoir', 'temps' => 'futur', 'personnes' => ["j'", 'tu']], ['formes' => [['aurai'], ['auras']]]],
    'écoute à taper' => ['ecoute', ['texte' => 'un cheval', 'langue' => 'fr-FR'], ['reponses' => ['un cheval']]],
    'lecture' => ['lecture_comprehension', ['texte' => 'Il pleut.', 'questions' => [['type' => 'vrai_faux', 'affirmation' => 'Il fait beau.']]], ['questions' => [['valeur' => false]]]],
    'appariement avec intrus' => ['appariement', ['consigne' => 'Relie.', 'gauche' => ['dog', 'cat'], 'droite' => ['chat', 'chien', 'vache']], ['paires' => [1, 0]]],
]);

it('rejette un exercice mal formé', function (string $type, array $payload, array $solution, string $erreur) {
    expect(implode(' ', $this->registre->valider($type, $payload, $solution)))->toContain($erreur);
})->with([
    'type inconnu' => ['dessin_magique', [], [], 'inconnu'],
    'qcm sans choix' => ['qcm', ['question' => '?'], ['index' => 0], 'payload.choix'],
    'qcm : bonne réponse hors choix' => ['qcm', ['question' => '?', 'choix' => ['a', 'b']], ['index' => 2], 'ne fait pas partie des choix'],
    'trous : nombre incohérent' => ['texte_a_trous', ['texte' => 'Il ___ et ___.'], ['trous' => [['fait']]], '2 trou(s)'],
    'classement : catégorie inexistante' => ['classement', ['consigne' => 'Range.', 'elements' => ['a', 'b'], 'categories' => ['X', 'Y']], ['affectation' => [0, 2]], 'catégorie qui n'],
    'classement : élément oublié dans l’ordre' => ['classement', ['consigne' => 'Range.', 'elements' => ['a', 'b', 'c']], ['ordre' => [0, 1, 1]], 'une seule fois'],
    'appariement : deux fois la même paire' => ['appariement', ['consigne' => 'Relie.', 'gauche' => ['a', 'b'], 'droite' => ['x', 'y']], ['paires' => [0, 0]], 'solution.paires'],
    'appariement : paire manquante' => ['appariement', ['consigne' => 'Relie.', 'gauche' => ['a', 'b', 'c'], 'droite' => ['x', 'y', 'z']], ['paires' => [0, 1]], 'une paire pour chacun'],
    'frise : période à l’envers' => ['droite_graduee', ['consigne' => 'Place.', 'min' => 400, 'max' => 1800, 'pas' => 100, 'periodes' => [['nom' => 'Moyen Âge', 'debut' => 1492, 'fin' => 476]]], ['valeur' => 500], 'La période « Moyen Âge » doit finir après son début'],
    'droite : point hors de la droite' => ['droite_graduee', ['consigne' => 'Place.', 'min' => 0, 'max' => 1, 'pas' => 0.1], ['valeur' => 2], 'hors de la droite'],
    'opération posée : résultat faux' => ['calcul_pose', ['operation' => 'addition', 'operandes' => ['1 234', '567']], ['resultat' => '1 791'], 'le résultat est 1801'],
    'conjugaison : personne sans forme' => ['conjugaison_tableau', ['verbe' => 'avoir', 'temps' => 'futur', 'personnes' => ["j'", 'tu']], ['formes' => [['aurai']]], 'chacune des 2 personnes'],
    'écoute : langue inconnue' => ['ecoute', ['texte' => 'Hola', 'langue' => 'es-ES'], ['reponses' => ['hola']], 'payload.langue'],
    'lecture : sous-question mal formée' => ['lecture_comprehension', ['texte' => 'Il pleut.', 'questions' => [['type' => 'qcm', 'question' => 'Quoi ?', 'choix' => ['a', 'b']]]], ['questions' => [['index' => 4]]], 'Question 1 :'],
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
