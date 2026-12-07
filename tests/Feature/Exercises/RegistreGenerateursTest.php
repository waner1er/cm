<?php

use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\RegistreGenerateurs;
use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Models\Exercise;
use App\Models\Notion;
use Random\Engine\Mt19937;
use Random\Randomizer;

beforeEach(function () {
    $this->generateurs = app(RegistreGenerateurs::class);
});

/**
 * Valeur d'une expression écrite à la française (« (1 247 + 3,5) × 2 »), calculée sans passer par les générateurs.
 */
function evaluer(string $expression): float
{
    $php = str_replace(["\u{202F}", "\u{00A0}", ',', '×', '−', ':'], ['', '', '.', '*', '-', '/'], trim($expression));

    if (preg_match('/^[\d.+\-*\/() ]+$/', $php) !== 1) {
        throw new InvalidArgumentException("Expression non calculable : {$expression}");
    }

    return (float) eval("return {$php};");
}

/**
 * Refait le calcul d'un exercice généré à partir de son seul énoncé et vérifie la réponse attendue.
 */
function verifierReponse(ExerciceGenere $exercice): void
{
    $payload = $exercice->payload;
    $attendue = match ($exercice->type) {
        'qcm' => $payload['choix'][$exercice->solution['index']],
        'saisie_courte' => $exercice->solution['reponses'][0],
        default => null,
    };

    if ($exercice->type === 'conjugaison_tableau') {
        expect($payload['personnes'])->toHaveCount(count($exercice->solution['formes']))
            ->and(count($payload['personnes']))->toBeIn($exercice->difficulte === 1 ? [3] : [4, 6]);

        foreach ($payload['personnes'] as $rang => $personne) {
            $forme = $exercice->solution['formes'][$rang][0];
            expect($forme)->not->toBeEmpty();

            if (in_array($personne, ['je', "j'"], true)) {
                expect($personne === "j'")->toBe(preg_match('/^[aeiouyéèêh]/u', $forme) === 1);
            }
        }

        return;
    }

    if ($exercice->type === 'calcul_pose') {
        $signe = ['addition' => '+', 'soustraction' => '-', 'multiplication' => '*'][$payload['operation']];

        expect(evaluer($exercice->solution['resultat']))->toEqualWithDelta(evaluer(implode(" {$signe} ", $payload['operandes'])), 1e-9);

        return;
    }

    if ($exercice->type === 'texte_a_trous') {
        preg_match('/division de (.+) par (\d)\./u', $payload['consigne'], $morceaux);
        [$quotient, $reste] = array_map(fn (array $trou): float => evaluer($trou[0]), $exercice->solution['trous']);

        expect($quotient * (int) $morceaux[2] + $reste)->toBe(evaluer($morceaux[1]))
            ->and($reste)->toBeGreaterThanOrEqual(0.0)->toBeLessThan((float) $morceaux[2]);

        return;
    }

    $question = $payload['question'];

    if (preg_match('/^Trouve le nombre manquant : (.+) = (.+)$/u', $question, $morceaux) === 1) {
        expect(evaluer(str_replace('…', $attendue, $morceaux[1])))->toEqualWithDelta(evaluer($morceaux[2]), 1e-9);
    } elseif (preg_match('/^Sans poser l\'opération, quel nombre est le plus proche de (.+) \?$/u', $question, $morceaux) === 1) {
        $exact = evaluer($morceaux[1]);
        $ecarts = array_map(fn (string $choix): float => abs(evaluer($choix) - $exact), $payload['choix']);
        expect(abs(evaluer($attendue) - $exact))->toBe(min($ecarts));
    } elseif (preg_match('/\((\d+\/\d+)\) \?$/u', $question, $morceaux) === 1) {
        expect(evaluer($attendue))->toEqualWithDelta(evaluer($morceaux[1]), 1e-9);
    } elseif (preg_match('/^(?:Combien font|Calcule :) (.+?)(?: \?)?$/u', $question, $morceaux) === 1) {
        expect(evaluer($attendue))->toEqualWithDelta(evaluer($morceaux[1]), 1e-9);
    } else {
        throw new LogicException("Énoncé que le test ne sait pas recalculer : {$question}");
    }
}

it('ne produit que des exercices valides et justes, à chaque difficulté', function (string $notion, int $difficulte) {
    $exercices = $this->generateurs->tirer($notion, 40, new Randomizer(new Mt19937($difficulte)), $difficulte);

    expect($exercices)->toHaveCount(40);

    foreach ($exercices as $exercice) {
        expect($exercice->difficulte)->toBe($difficulte)
            ->and($exercice->explication)->not->toBeEmpty()
            ->and($exercice->indice)->not->toBeEmpty();
        verifierReponse($exercice);
    }
})->with(fn (): array => array_map(fn (string $classe): string => $classe::notion(), RegistreGenerateurs::GENERATEURS))
    ->with([1, 2, 3]);

it('fait monter la difficulté au fil des exercices tirés', function () {
    $exercices = $this->generateurs->tirer('maths-faits-numeriques', 9);

    expect(array_map(fn (ExerciceGenere $exercice): int => $exercice->difficulte, $exercices))->toBe([1, 1, 1, 2, 2, 2, 3, 3, 3]);
});

it('enregistre les exercices générés comme validés et réutilise un tirage déjà en base', function () {
    $notion = Notion::factory()->create(['slug' => 'maths-faits-numeriques']);

    $premier = $this->generateurs->generer($notion, 5, new Randomizer(new Mt19937(42)));
    $second = $this->generateurs->generer($notion, 5, new Randomizer(new Mt19937(42)));

    expect(Exercise::count())->toBe(5)
        ->and($second->modelKeys())->toBe($premier->modelKeys())
        ->and(Exercise::query()->valides()->where('source', SourceExercice::Generateur)->whereBelongsTo($notion)->count())->toBe(5)
        ->and($premier->first()->ref)->toStartWith('maths-faits-numeriques-gen-')
        ->and($premier->first()->statut)->toBe(StatutExercice::Valide);
});

it('refuse de tirer pour une notion sans générateur', function () {
    $this->generateurs->tirer('fr-synonymes-antonymes', 3);
})->throws(LogicException::class, 'Aucun générateur pour la notion fr-synonymes-antonymes.');

it('affiche des exemples d’un générateur sans rien enregistrer', function () {
    $this->artisan('exercices:generer', ['notion' => 'maths-division-euclidienne', '--nombre' => 2])
        ->expectsOutputToContain('Quotient')
        ->assertSuccessful();

    expect(Exercise::count())->toBe(0);
});

it('affiche les exemples d’opérations posées', function () {
    $this->artisan('exercices:generer', ['notion' => 'maths-multiplication-posee', '--nombre' => 1, '--difficulte' => 3])
        ->expectsOutputToContain('calcul_pose Pose et calcule.')
        ->expectsOutputToContain('(virgule à placer)')
        ->assertSuccessful();
});

it('refuse d’afficher des exemples pour une notion sans générateur', function () {
    $this->artisan('exercices:generer', ['notion' => 'fr-synonymes-antonymes'])
        ->expectsOutputToContain('Aucun générateur')
        ->assertFailed();
});
