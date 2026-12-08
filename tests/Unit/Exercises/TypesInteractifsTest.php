<?php

use App\Exercises\Melangeur;
use App\Exercises\Types\Appariement;
use App\Exercises\Types\CalculPose;
use App\Exercises\Types\Classement;
use App\Exercises\Types\ConjugaisonTableau;
use App\Exercises\Types\DroiteGraduee;
use App\Exercises\Types\Ecoute;
use App\Exercises\Types\LectureComprehension;

describe('classement par catégories', function () {
    $type = new Classement;
    $payload = ['consigne' => 'Range les mots.', 'elements' => ['chat', 'courir', 'table', 'manger'], 'categories' => ['Noms', 'Verbes']];
    $solution = ['affectation' => [0, 1, 0, 1]];

    it('donne tous les points quand chaque élément est dans sa catégorie', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['categories' => [[2, 0], [3, 1]]]))
            ->correct->toBeTrue()
            ->score->toBe(1.0);
    });

    it('compte un point par élément bien rangé et cite les erreurs', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['categories' => [[0, 1, 2], [3]]]))
            ->correct->toBeFalse()
            ->score->toBe(0.75)
            ->feedback->toBe('3 sur 4. « courir » va dans « Verbes ».');
    });

    it('exige que tous les éléments soient rangés une seule fois', function () use ($type, $payload) {
        expect($type->estRepondu($payload, ['categories' => [[0, 2], [3]]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['categories' => [[0, 2, 1], [3, 1]]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['categories' => [[0, 2], [], [1, 3]]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['categories' => [[0, 2], [1, 3]]]))->toBeTrue();
    });

    it('rend la réponse lisible', function () use ($type, $payload) {
        expect($type->reponseLisible($payload, ['categories' => [[0, 2], [1, 3]]]))->toBe('Noms : chat, table · Verbes : courir, manger');
    });
});

describe('classement dans l’ordre', function () {
    $type = new Classement;
    $payload = ['consigne' => 'Du plus ancien au plus récent.', 'elements' => ['Préhistoire', 'Antiquité', 'Moyen Âge', 'Temps modernes', 'Époque contemporaine']];
    $solution = ['ordre' => [0, 1, 2, 3, 4]];

    it('accepte le bon ordre', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['ordre' => [0, 1, 2, 3, 4]])->correct)->toBeTrue();
    });

    it('coûte peu quand un seul élément est déplacé, beaucoup quand tout est inversé', function () use ($type, $payload, $solution) {
        $unDeplace = $type->grade($payload, $solution, ['ordre' => [1, 2, 3, 4, 0]]);
        $inverse = $type->grade($payload, $solution, ['ordre' => [4, 3, 2, 1, 0]]);

        expect($unDeplace->score)->toBe(0.75)
            ->and($unDeplace->feedback)->toBe('Le bon ordre : Préhistoire → Antiquité → Moyen Âge → Temps modernes → Époque contemporaine.')
            ->and($inverse->score)->toBe(0.0);
    });

    it('n’accepte qu’une permutation complète comme réponse', function () use ($type, $payload) {
        expect($type->estRepondu($payload, ['ordre' => [0, 1, 2, 3]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['ordre' => [0, 1, 2, 3, 3]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['ordre' => [4, 3, 2, 1, 0]]))->toBeTrue();
    });
});

describe('appariement', function () {
    $type = new Appariement;
    $payload = ['consigne' => 'Relie.', 'gauche' => ['dog', 'cat', 'bird'], 'droite' => ['chat', 'oiseau', 'chien', 'poisson']];
    $solution = ['paires' => [2, 0, 1]];

    it('donne tous les points quand toutes les paires sont justes', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['paires' => [2, 0, 1]]))->correct->toBeTrue()->score->toBe(1.0);
    });

    it('donne un score partiel et rappelle les bonnes paires', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['paires' => [2, 3, '1']]))
            ->correct->toBeFalse()
            ->feedback->toBe('2 sur 3. À retenir : cat → chat.')
            ->score->toEqualWithDelta(2 / 3, 1e-9);
    });

    it('exige une étiquette différente dans chaque case', function () use ($type, $payload) {
        expect($type->estRepondu($payload, ['paires' => [2, 0, null]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['paires' => [2, 2, 1]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['paires' => [2, 0, 9]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['paires' => [2, 3, 1]]))->toBeTrue();
    });
});

describe('droite_graduee', function () {
    $type = new DroiteGraduee;
    $placer = ['consigne' => 'Place 3/4.', 'min' => 0, 'max' => 2, 'pas' => 0.25, 'etiquettes' => [0, 1, 2]];

    it('accepte le point exact et refuse le voisin', function () use ($type, $placer) {
        expect($type->grade($placer, ['valeur' => 0.75, 'texte' => '3/4'], ['valeur' => '0.75'])->correct)->toBeTrue()
            ->and($type->grade($placer, ['valeur' => 0.75, 'texte' => '3/4'], ['valeur' => 1])->feedback)->toBe('Le point devait être à 3/4.');
    });

    it('accepte un point proche quand la solution a une tolérance', function () use ($type) {
        $payload = ['consigne' => 'Place 2,5 environ.', 'min' => 0, 'max' => 10, 'pas' => 1, 'precision' => 0.1];

        expect($type->grade($payload, ['valeur' => 2.5, 'tolerance' => 0.2], ['valeur' => 2.7])->correct)->toBeTrue()
            ->and($type->grade($payload, ['valeur' => 2.5, 'tolerance' => 0.2], ['valeur' => 2.8])->correct)->toBeFalse();
    });

    it('lit l’abscisse tapée, en fraction ou en décimal', function () use ($type) {
        $payload = ['consigne' => 'Quelle est l’abscisse du point ?', 'min' => 0, 'max' => 1, 'pas' => 0.1, 'mode' => 'lire', 'point' => 0.3];

        expect($type->grade($payload, ['reponses' => ['0,3', '3/10']], ['texte' => '3 / 10'])->correct)->toBeTrue()
            ->and($type->grade($payload, ['reponses' => ['0,3', '3/10']], ['texte' => '0.3'])->correct)->toBeTrue()
            ->and($type->estRepondu($payload, ['valeur' => 0.3]))->toBeFalse();
    });

    it('refuse une droite dont l’aimant ne permet pas d’atteindre la solution', function () use ($type, $placer) {
        expect($type->coherence($placer, ['valeur' => 0.7]))->toHaveCount(1)
            ->and($type->coherence([...$placer, 'pas' => 0.3], ['valeur' => 0.75]))->not->toBe([]);
    });
});

describe('calcul_pose', function () {
    $type = new CalculPose;

    it('dispose une addition de décimaux en alignant les virgules', function () {
        $disposition = CalculPose::disposition(['operation' => 'addition', 'operandes' => ['12,5', '3,75']]);

        expect($disposition['largeur'])->toBe(5)
            ->and($disposition['operandes'][0]['cases'])->toBe([null, '1', '2', '5', null])
            ->and($disposition['operandes'][1]['cases'])->toBe([null, null, '3', '7', '5'])
            ->and($disposition['resultat']['cases'])->toBe([null, '1', '6', '2', '5'])
            ->and($disposition['resultat']['virgule'])->toBe(2)
            ->and($disposition['valeur'])->toBe('16,25');
    });

    it('garde le zéro des unités d’un décimal plus petit que 1', function () {
        $disposition = CalculPose::disposition(['operation' => 'multiplication', 'operandes' => ['0,25', '3']]);

        expect($disposition['operandes'][0]['cases'])->toBe([null, '0', '2', '5'])
            ->and($disposition['valeur'])->toBe('0,75');
    });

    it('calcule les produits partiels d’une multiplication à deux chiffres', function () {
        $disposition = CalculPose::disposition(['operation' => 'multiplication', 'operandes' => ['123', '45']]);

        expect($disposition['produits'][0]['cases'])->toBe([null, null, '6', '1', '5'])
            ->and($disposition['produits'][1]['cases'])->toBe([null, '4', '9', '2', '0'])
            ->and($disposition['produits'][1]['decalage'])->toBe(1)
            ->and($disposition['valeur'])->toBe('5535');
    });

    it('corrige case par case, sans compter les zéros de décalage', function () use ($type) {
        $payload = ['operation' => 'multiplication', 'operandes' => ['123', '45']];
        $solution = ['resultat' => '5 535'];
        $juste = ['resultat' => [1 => '5', 2 => '5', 3 => '3', 4 => '5'], 'produits' => [[2 => '6', 3 => '1', 4 => '5'], [1 => '4', 2 => '9', 3 => '2']]];

        expect($type->grade($payload, $solution, $juste)->correct)->toBeTrue();

        $juste['resultat'][3] = '4';
        expect($type->grade($payload, $solution, $juste))
            ->score->toBe(9 / 10)
            ->feedback->toBe('9 case(s) juste(s) sur 10. 123 × 45 = 5 535.');
    });

    it('compte un chiffre en trop comme une erreur', function () use ($type) {
        $payload = ['operation' => 'addition', 'operandes' => ['12', '30']];

        expect($type->grade($payload, ['resultat' => '42'], ['resultat' => ['1', '4', '2']])->score)->toBe(2 / 3);
    });

    it('compte la virgule à placer comme une case', function () use ($type) {
        $payload = ['operation' => 'multiplication', 'operandes' => ['2,35', '4'], 'virgule_a_placer' => true];
        $chiffres = [0 => null, 1 => '9', 2 => '4', 3 => '0'];

        expect(CalculPose::disposition($payload)['resultat']['virgule'])->toBe(1)
            ->and($type->grade($payload, ['resultat' => '9,4'], ['resultat' => $chiffres, 'virgule' => 1])->correct)->toBeTrue()
            ->and($type->grade($payload, ['resultat' => '9,4'], ['resultat' => $chiffres, 'virgule' => 2])->score)->toBe(0.75)
            ->and($type->reponseLisible($payload, ['resultat' => $chiffres, 'virgule' => 1]))->toBe('2,35 × 4 = 9,40');
    });

    it('refuse une solution fausse ou une opération mal posée', function () use ($type) {
        expect($type->coherence(['operation' => 'addition', 'operandes' => ['1 234', '567']], ['resultat' => '1 801']))->toBe([])
            ->and($type->coherence(['operation' => 'addition', 'operandes' => ['1 234', '567']], ['resultat' => '1 791']))->toBe(['Calcul : le résultat est 1801, pas 1 791.'])
            ->and($type->coherence(['operation' => 'soustraction', 'operandes' => ['12', '30']], ['resultat' => '18']))->not->toBe([])
            ->and($type->coherence(['operation' => 'multiplication', 'operandes' => ['12', '30']], ['resultat' => '360']))->not->toBe([]);
    });
});

describe('conjugaison_tableau', function () {
    $type = new ConjugaisonTableau;
    $payload = ['verbe' => 'aimer', 'temps' => 'présent', 'personnes' => ["j'", 'tu', 'il / elle / on']];
    $solution = ['formes' => [['aime'], ['aimes'], ['aime']]];

    it('corrige chaque personne et tolère le pronom retapé', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['formes' => ["j'aime", 'Tu aimes', 'elle aime']])->correct)->toBeTrue();
    });

    it('donne un score partiel et rappelle les bonnes formes', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['formes' => ['aime', 'aime', 'aime']]))
            ->score->toEqualWithDelta(2 / 3, 1e-9)
            ->feedback->toBe('2 sur 3. À retenir : tu aimes.');
    });

    it('exige une forme par personne', function () use ($type, $payload) {
        expect($type->estRepondu($payload, ['formes' => ['aime', '', 'aime']]))->toBeFalse()
            ->and($type->reponseLisible($payload, ['formes' => ['aime', 'aimes', 'aime']]))->toBe("j'aime · tu aimes · il aime");
    });
});

describe('ecoute', function () {
    $type = new Ecoute;

    it('corrige comme un QCM quand il y a des choix', function () use ($type) {
        $payload = ['texte' => 'Blue', 'langue' => 'en-GB', 'choix' => ['rouge', 'bleu', 'vert']];

        expect($type->grade($payload, ['index' => 1], ['index' => 1])->correct)->toBeTrue()
            ->and($type->grade($payload, ['index' => 1], ['index' => 0])->feedback)->toBe('La bonne réponse était : bleu.');
    });

    it('corrige comme une saisie sinon', function () use ($type) {
        $payload = ['texte' => 'un éléphant', 'langue' => 'fr-FR'];

        expect($type->grade($payload, ['reponses' => ['éléphant']], ['texte' => 'Éléphant'])->correct)->toBeTrue()
            ->and($type->estRepondu($payload, ['texte' => ' ']))->toBeFalse();
    });
});

describe('lecture_comprehension', function () {
    $type = new LectureComprehension;
    $payload = ['texte' => 'Le renard entra dans le poulailler.', 'questions' => [
        ['type' => 'qcm', 'question' => 'Qui entre ?', 'choix' => ['le loup', 'le renard']],
        ['type' => 'vrai_faux', 'affirmation' => 'Il entre dans une grange.'],
        ['type' => 'saisie_courte', 'question' => 'Dans quoi entre-t-il ?'],
    ]];
    $solution = ['questions' => [['index' => 1], ['valeur' => false], ['reponses' => ['le poulailler', 'poulailler']]]];

    it('fait la moyenne des sous-questions', function () use ($type, $payload, $solution) {
        expect($type->grade($payload, $solution, ['questions' => [['index' => 1], ['valeur' => '0'], ['texte' => 'poulailler']]])->correct)->toBeTrue();

        expect($type->grade($payload, $solution, ['questions' => [['index' => 0], ['valeur' => '0'], ['texte' => 'poulailler']]]))
            ->score->toEqualWithDelta(2 / 3, 1e-9)
            ->feedback->toBe('2 question(s) juste(s) sur 3. Question 1 : La bonne réponse était : le renard.');
    });

    it('exige une réponse à chaque question', function () use ($type, $payload) {
        expect($type->estRepondu($payload, ['questions' => [['index' => 1], ['valeur' => '0']]]))->toBeFalse()
            ->and($type->estRepondu($payload, ['questions' => [['index' => 1], ['valeur' => '0'], ['texte' => 'x']]]))->toBeTrue();
    });
});

it('ne remet jamais les lettres dans l’ordre du mot, même avec des lettres répétées', function () {
    foreach (['elle', 'arbre', 'ballon', 'été', 'pomme', 'chat'] as $mot) {
        $lettres = mb_str_split($mot);

        foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $graine) {
            $affichees = implode('', array_map(fn (int $index): string => $lettres[$index], Melangeur::ordre(count($lettres), [$mot, $graine], $lettres)));

            expect($affichees)->not->toBe($mot);
        }
    }
});

it('mélange de façon stable, sans jamais rendre l’ordre d’origine', function () {
    foreach (range(2, 8) as $nombre) {
        foreach (['a', 'b', 'c', 'd'] as $graine) {
            $ordre = Melangeur::ordre($nombre, $graine);

            expect($ordre)->not->toBe(range(0, $nombre - 1))
                ->and(Melangeur::ordre($nombre, $graine))->toBe($ordre)
                ->and(collect($ordre)->sort()->values()->all())->toBe(range(0, $nombre - 1));
        }
    }
});
