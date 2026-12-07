<?php

use App\Exercises\Generators\Conjugueur;

/**
 * Table de référence écrite à la main : je, tu, il, nous, vous, ils (première forme acceptée).
 */
dataset('reference', [
    'chanter présent' => ['chanter', 'present', ['chante', 'chantes', 'chante', 'chantons', 'chantez', 'chantent']],
    'commencer présent' => ['commencer', 'present', ['commence', 'commences', 'commence', 'commençons', 'commencez', 'commencent']],
    'manger présent' => ['manger', 'present', ['mange', 'manges', 'mange', 'mangeons', 'mangez', 'mangent']],
    'appeler présent' => ['appeler', 'present', ['appelle', 'appelles', 'appelle', 'appelons', 'appelez', 'appellent']],
    'jeter présent' => ['jeter', 'present', ['jette', 'jettes', 'jette', 'jetons', 'jetez', 'jettent']],
    'acheter présent' => ['acheter', 'present', ['achète', 'achètes', 'achète', 'achetons', 'achetez', 'achètent']],
    'lever présent' => ['lever', 'present', ['lève', 'lèves', 'lève', 'levons', 'levez', 'lèvent']],
    'promener présent' => ['promener', 'present', ['promène', 'promènes', 'promène', 'promenons', 'promenez', 'promènent']],
    'espérer présent' => ['espérer', 'present', ['espère', 'espères', 'espère', 'espérons', 'espérez', 'espèrent']],
    'préférer présent' => ['préférer', 'present', ['préfère', 'préfères', 'préfère', 'préférons', 'préférez', 'préfèrent']],
    'nettoyer présent' => ['nettoyer', 'present', ['nettoie', 'nettoies', 'nettoie', 'nettoyons', 'nettoyez', 'nettoient']],
    'essuyer présent' => ['essuyer', 'present', ['essuie', 'essuies', 'essuie', 'essuyons', 'essuyez', 'essuient']],
    'payer présent' => ['payer', 'present', ['paie', 'paies', 'paie', 'payons', 'payez', 'paient']],
    'tester présent' => ['tester', 'present', ['teste', 'testes', 'teste', 'testons', 'testez', 'testent']],
    'finir présent' => ['finir', 'present', ['finis', 'finis', 'finit', 'finissons', 'finissez', 'finissent']],
    'être présent' => ['être', 'present', ['suis', 'es', 'est', 'sommes', 'êtes', 'sont']],
    'prendre présent' => ['prendre', 'present', ['prends', 'prends', 'prend', 'prenons', 'prenez', 'prennent']],
    'chanter imparfait' => ['chanter', 'imparfait', ['chantais', 'chantais', 'chantait', 'chantions', 'chantiez', 'chantaient']],
    'commencer imparfait' => ['commencer', 'imparfait', ['commençais', 'commençais', 'commençait', 'commencions', 'commenciez', 'commençaient']],
    'manger imparfait' => ['manger', 'imparfait', ['mangeais', 'mangeais', 'mangeait', 'mangions', 'mangiez', 'mangeaient']],
    'nettoyer imparfait' => ['nettoyer', 'imparfait', ['nettoyais', 'nettoyais', 'nettoyait', 'nettoyions', 'nettoyiez', 'nettoyaient']],
    'finir imparfait' => ['finir', 'imparfait', ['finissais', 'finissais', 'finissait', 'finissions', 'finissiez', 'finissaient']],
    'être imparfait' => ['être', 'imparfait', ['étais', 'étais', 'était', 'étions', 'étiez', 'étaient']],
    'voir imparfait' => ['voir', 'imparfait', ['voyais', 'voyais', 'voyait', 'voyions', 'voyiez', 'voyaient']],
    'faire imparfait' => ['faire', 'imparfait', ['faisais', 'faisais', 'faisait', 'faisions', 'faisiez', 'faisaient']],
    'chanter futur' => ['chanter', 'futur', ['chanterai', 'chanteras', 'chantera', 'chanterons', 'chanterez', 'chanteront']],
    'appeler futur' => ['appeler', 'futur', ['appellerai', 'appelleras', 'appellera', 'appellerons', 'appellerez', 'appelleront']],
    'acheter futur' => ['acheter', 'futur', ['achèterai', 'achèteras', 'achètera', 'achèterons', 'achèterez', 'achèteront']],
    'lever futur' => ['lever', 'futur', ['lèverai', 'lèveras', 'lèvera', 'lèverons', 'lèverez', 'lèveront']],
    'nettoyer futur' => ['nettoyer', 'futur', ['nettoierai', 'nettoieras', 'nettoiera', 'nettoierons', 'nettoierez', 'nettoieront']],
    'envoyer futur' => ['envoyer', 'futur', ['enverrai', 'enverras', 'enverra', 'enverrons', 'enverrez', 'enverront']],
    'finir futur' => ['finir', 'futur', ['finirai', 'finiras', 'finira', 'finirons', 'finirez', 'finiront']],
    'aller futur' => ['aller', 'futur', ['irai', 'iras', 'ira', 'irons', 'irez', 'iront']],
    'venir futur' => ['venir', 'futur', ['viendrai', 'viendras', 'viendra', 'viendrons', 'viendrez', 'viendront']],
    'pouvoir futur' => ['pouvoir', 'futur', ['pourrai', 'pourras', 'pourra', 'pourrons', 'pourrez', 'pourront']],
    'voir futur' => ['voir', 'futur', ['verrai', 'verras', 'verra', 'verrons', 'verrez', 'verront']],
    'chanter passé composé' => ['chanter', 'passe_compose', ['ai chanté', 'as chanté', 'a chanté', 'avons chanté', 'avez chanté', 'ont chanté']],
    'finir passé composé' => ['finir', 'passe_compose', ['ai fini', 'as fini', 'a fini', 'avons fini', 'avez fini', 'ont fini']],
    'être passé composé' => ['être', 'passe_compose', ['ai été', 'as été', 'a été', 'avons été', 'avez été', 'ont été']],
    'prendre passé composé' => ['prendre', 'passe_compose', ['ai pris', 'as pris', 'a pris', 'avons pris', 'avez pris', 'ont pris']],
    'aller passé composé' => ['aller', 'passe_compose', ['suis allé', 'es allé', 'est allé', 'sommes allés', 'êtes allés', 'sont allés']],
    'tomber passé composé' => ['tomber', 'passe_compose', ['suis tombé', 'es tombé', 'est tombé', 'sommes tombés', 'êtes tombés', 'sont tombés']],
]);

it('conjugue comme la table de référence', function (string $verbe, string $temps, array $attendues) {
    expect(array_map(fn (array $formes): string => $formes[0], Conjugueur::conjuguer($verbe, $temps)))->toBe($attendues);
})->with('reference');

it('accepte les deux orthographes admises', function () {
    expect(Conjugueur::conjuguer('payer', 'present')[0])->toBe(['paie', 'paye'])
        ->and(Conjugueur::conjuguer('payer', 'futur')[0])->toBe(['paierai', 'payerai'])
        ->and(Conjugueur::conjuguer('espérer', 'futur')[0])->toBe(['espérerai', 'espèrerai'])
        ->and(Conjugueur::conjuguer('venir', 'passe_compose')[2])->toBe(['est venu', 'est venue'])
        ->and(Conjugueur::conjuguer('aller', 'passe_compose')[5])->toBe(['sont allés', 'sont allées']);
});

it('élide le pronom devant une voyelle ou un h muet', function () {
    expect(Conjugueur::pronom(0, 'aime'))->toBe("j'")
        ->and(Conjugueur::pronom(0, 'habite'))->toBe("j'")
        ->and(Conjugueur::pronom(0, 'suis allé'))->toBe('je')
        ->and(Conjugueur::pronom(3, 'aimons'))->toBe('nous');
});

it('refuse un verbe qu’il ne sait pas conjuguer', function () {
    Conjugueur::conjuguer('partir', 'present');
})->throws(InvalidArgumentException::class);
