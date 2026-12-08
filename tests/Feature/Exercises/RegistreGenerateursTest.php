<?php

use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\Generators\GenerateurReservoir;
use App\Exercises\RegistreGenerateurs;
use App\Exercises\RegistreTypes;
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

    if ($exercice->type === 'vrai_faux' && preg_match('/^(.+) est (le double|la moitié) de (.+)\.$/u', $payload['affirmation'], $morceaux) === 1) {
        $juste = $morceaux[2] === 'le double' ? 2 * evaluer($morceaux[3]) : evaluer($morceaux[3]) / 2;

        expect($exercice->solution['valeur'])->toBe(abs(evaluer($morceaux[1]) - $juste) < 1e-9);

        return;
    }

    if (! in_array($exercice->type, ['qcm', 'saisie_courte', 'conjugaison_tableau', 'calcul_pose', 'texte_a_trous'], true)) {
        return;
    }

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
    } elseif (preg_match('/^(.+) \+ \? = (.+)$/u', $question, $morceaux) === 1) {
        expect(evaluer($attendue))->toEqualWithDelta(evaluer($morceaux[2]) - evaluer($morceaux[1]), 1e-9);
    } elseif (preg_match('/^(.+) = \?$/u', $question, $morceaux) === 1) {
        expect(evaluer($attendue))->toEqualWithDelta(evaluer($morceaux[1]), 1e-9);
    } elseif (preg_match('/^(?:Sans poser l\'opération, quel nombre est le plus proche|Le plus proche) de (.+) \?$/u', $question, $morceaux) === 1) {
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

it('ne produit que des exercices valides et justes, à chaque difficulté', function (string $classe, int $difficulte) {
    $generateur = new $classe;
    $hasard = new Randomizer(new Mt19937($difficulte));
    $types = app(RegistreTypes::class);

    foreach (range(1, 40) as $tour) {
        $exercice = $generateur->generer($difficulte, $hasard);

        expect($types->valider($exercice->type, $exercice->payload, $exercice->solution))->toBe([])
            ->and($exercice->difficulte)->toBe($difficulte)
            ->and($exercice->explication)->not->toBeEmpty();
        verifierReponse($exercice);
    }
})->with(RegistreGenerateurs::GENERATEURS)
    ->with([1, 2, 3]);

it('tire des exercices valides dans chaque réservoir relu', function (string $notion) {
    $generateurs = app(RegistreGenerateurs::class);

    foreach ([1, 2, 3] as $difficulte) {
        $exercices = $generateurs->tirer($notion, 12, new Randomizer(new Mt19937($difficulte)), $difficulte);

        expect($exercices)->not->toBeEmpty();
    }
})->with(fn (): array => array_map(fn (string $fichier): string => basename($fichier, '.yaml'), glob(dirname(__DIR__, 3).'/database/reservoirs/*/*.yaml')));

it('tire des exercices valides dans chaque section de chaque réservoir', function (string $notion) {
    $reservoir = app(RegistreGenerateurs::class)->reservoir($notion);
    $types = app(RegistreTypes::class);

    foreach (['bulles', 'paires', 'lettres', 'vrai_faux', 'ordre', 'categories', 'ecoute'] as $section) {
        $seul = $reservoir->seulement($section);

        foreach ($seul ? [1, 2, 3] : [] as $difficulte) {
            foreach (range(1, 6) as $tour) {
                $exercice = $seul->generer($difficulte, new Randomizer(new Mt19937($tour * 10 + $difficulte)));

                expect($types->valider($exercice->type, $exercice->payload, $exercice->solution))->toBe([], "{$notion}, section {$section}");

                if (isset($exercice->solution['ordre'])) {
                    expect($exercice->solution['ordre'])->toBe(array_keys($exercice->payload['elements']), "{$notion} : la liste est enregistrée dans le bon ordre, l'affichage la mélange");
                }
            }
        }
    }
})->with(fn (): array => array_map(fn (string $fichier): string => basename($fichier, '.yaml'), glob(dirname(__DIR__, 3).'/database/reservoirs/*/*.yaml')));

it('n’écrit dans les réservoirs que des notions du référentiel et des cartes sans doublon', function () {
    $slugs = collect(glob(database_path('programme/*.yaml')))
        ->flatMap(fn (string $fichier): array => preg_match_all('/slug:\s*(\S+)/', file_get_contents($fichier), $morceaux) ? $morceaux[1] : []);

    foreach (GenerateurReservoir::charger(database_path('reservoirs')) as $generateur) {
        expect($slugs)->toContain($generateur->notion());

        foreach ($generateur->reservoir()['paires'] ?? [] as $liste) {
            $cartes = array_map(strval(...), array_merge(...$liste['paires']));
            expect($cartes)->toBe(array_values(array_unique($cartes)), "Carte en double dans {$generateur->notion()}");
        }

        foreach ($generateur->reservoir()['bulles'] ?? [] as $liste) {
            expect(array_intersect($liste['bonnes'], $liste['pieges']))->toBeEmpty("Bulle à la fois bonne et piège dans {$generateur->notion()}");
        }

        foreach ($generateur->reservoir()['ordre'] ?? [] as $liste) {
            $elements = array_map(strval(...), $liste['elements']);
            expect($elements)->toBe(array_values(array_unique($elements)), "Élément en double à ranger dans {$generateur->notion()}");
        }

        foreach ($generateur->reservoir()['categories'] ?? [] as $liste) {
            $elements = array_map(strval(...), array_merge(...array_values($liste['categories'])));
            expect($elements)->toBe(array_values(array_unique($elements)), "Élément dans deux catégories dans {$generateur->notion()}");
        }
    }
});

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
    $this->generateurs->tirer('arts-musee-patrimoine', 3);
})->throws(LogicException::class, 'Aucun générateur pour la notion arts-musee-patrimoine.');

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
    $this->artisan('exercices:generer', ['notion' => 'arts-musee-patrimoine'])
        ->expectsOutputToContain('Aucun générateur')
        ->assertFailed();
});
