<?php

use App\Exercises\RegistreGenerateurs;
use App\Exercises\RegistreTypes;
use App\Exercises\Types\Tablette;
use Illuminate\Support\Facades\Process;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Réponses justes, fausses et partielles pour un exercice, construites à partir de sa solution.
 *
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $solution
 * @return list<array<string, mixed>>
 */
function reponsesDeTest(string $type, array $payload, array $solution): array
{
    return match ($type) {
        'qcm' => [['index' => $solution['index']], ['index' => ($solution['index'] + 1) % count($payload['choix'])]],
        'vrai_faux' => [['valeur' => $solution['valeur'] ? '1' : '0'], ['valeur' => $solution['valeur'] ? '0' : '1']],
        'saisie_courte' => [['texte' => ' '.mb_strtoupper($solution['reponses'][0]).'.'], ['texte' => 'zzz']],
        'texte_a_trous' => [
            ['trous' => array_map(fn (array $acceptees): string => $acceptees[0], $solution['trous'])],
            ['trous' => ['xyz', ...array_map(fn (array $acceptees): string => $acceptees[0], array_slice($solution['trous'], 1))]],
        ],
        'appariement' => [
            ['paires' => $solution['paires']],
            ['paires' => array_combine(array_keys($solution['paires']), array_reverse(array_values($solution['paires'])))],
        ],
        'classement' => empty($payload['categories'])
            ? [['ordre' => $solution['ordre']], ['ordre' => array_reverse($solution['ordre'])], ['ordre' => [...array_slice($solution['ordre'], 1), $solution['ordre'][0]]]]
            : [
                ['categories' => collect($solution['affectation'])->groupBy(fn (int $categorie): int => $categorie, true)->map(fn ($elements) => $elements->keys()->all())->all()],
                ['categories' => [0 => array_keys($payload['elements'])]],
            ],
        'conjugaison_tableau' => [
            ['formes' => array_map(fn (string $personne, array $formes): string => $personne.' '.$formes[0], $payload['personnes'], $solution['formes'])],
            ['formes' => ['zzz', ...array_map(fn (array $formes): string => $formes[0], array_slice($solution['formes'], 1))]],
        ],
        'bulles' => [
            ['choisies' => $solution['bonnes']],
            ['choisies' => [...array_slice($solution['bonnes'], 1), ...array_slice(array_values(array_diff(array_keys($payload['bulles']), $solution['bonnes'])), 0, 1)]],
        ],
        'paires' => [['coups' => count($payload['paires'])], ['coups' => 3 * count($payload['paires'])]],
        'lettres' => [['mot' => mb_strtoupper($solution['mot'])], ['mot' => implode('', array_reverse(mb_str_split($solution['mot'])))]],
        'monnaie' => [
            ['pieces' => piecesPour($solution['montant'], $payload['pieces'])],
            ['pieces' => array_fill(0, intdiv($solution['montant'], min($payload['pieces'])), min($payload['pieces']))],
            ['pieces' => [max($payload['pieces'])]],
        ],
        'horloge' => [['heure' => sprintf('%02d:%s', (intval($solution['heure']) + 12) % 24, substr($solution['heure'], 3))], ['heure' => '00:05']],
        'tablette' => [
            ['cases' => range(0, intdiv(Tablette::total($payload) * $solution['numerateur'], $solution['denominateur']) - 1)],
            ['cases' => [0]],
        ],
        'carre_magique' => [
            ['cases' => array_filter($solution['grille'], fn (int $i): bool => $payload['grille'][$i] === null, ARRAY_FILTER_USE_KEY)],
            ['cases' => array_map(fn (int $valeur): int => $valeur + 1, array_filter($solution['grille'], fn (int $i): bool => $payload['grille'][$i] === null, ARRAY_FILTER_USE_KEY))],
        ],
        'pyramide' => [
            ['cases' => casesPyramide($payload, $solution, 0)],
            ['cases' => casesPyramide($payload, $solution, 1)],
        ],
        'compte_est_bon' => [['etapes' => $solution['etapes']], ['etapes' => [$solution['etapes'][0]]]],
        'programmation' => $payload['mode'] === 'construire'
            ? [['programme' => $solution['programme']], ['programme' => [['bloc' => 'avancer']]], ['programme' => array_fill(0, 12, ['bloc' => 'avancer'])]]
            : [['case' => $solution['case']], ['case' => [0, 0]]],
    };
}

/**
 * @param  list<int>  $valeurs
 * @return list<int>
 */
function piecesPour(int $montant, array $valeurs): array
{
    rsort($valeurs);
    $pieces = [];

    foreach ($valeurs as $valeur) {
        while ($montant >= $valeur) {
            $pieces[] = $valeur;
            $montant -= $valeur;
        }
    }

    return $pieces;
}

/**
 * @param  array<string, mixed>  $payload
 * @param  array<string, mixed>  $solution
 * @return array<string, int>
 */
function casesPyramide(array $payload, array $solution, int $ecart): array
{
    $cases = [];

    foreach ($payload['etages'] as $etage => $briques) {
        foreach ($briques as $rang => $valeur) {
            if ($valeur === null) {
                $cases["{$etage}-{$rang}"] = $solution['etages'][$etage][$rang] + ($ecart && $cases === [] ? $ecart : 0);
            }
        }
    }

    return $cases;
}

it('corrige dans le navigateur comme le serveur', function () {
    if (Process::run('node --version')->failed()) {
        $this->markTestSkipped('Node n’est pas installé.');
    }

    $types = app(RegistreTypes::class);
    $typesDemo = ['qcm', 'vrai_faux', 'saisie_courte', 'texte_a_trous', 'appariement', 'classement', 'conjugaison_tableau', 'bulles', 'paires', 'lettres', 'monnaie', 'horloge', 'tablette', 'carre_magique', 'pyramide', 'compte_est_bon', 'programmation'];
    $exercices = collect(glob(database_path('exercices/*/*.json')))
        ->flatMap(fn (string $fichier): array => json_decode(file_get_contents($fichier), true)['exercices'])
        ->map(fn (array $exercice): array => [$exercice['type'], $exercice['payload'], $exercice['solution']]);

    $generateurs = app(RegistreGenerateurs::class);
    $hasard = new Randomizer(new Mt19937(7));

    foreach ($generateurs->notions() as $notion) {
        foreach ($generateurs->tirer($notion, 6, $hasard) as $genere) {
            $exercices->push([$genere->type, $genere->payload, $genere->solution]);
        }
    }

    $cas = $exercices
        ->filter(fn (array $exercice): bool => in_array($exercice[0], $typesDemo, true))
        ->groupBy(fn (array $exercice): string => $exercice[0])
        ->flatMap(fn ($parType) => $parType->take(25))
        ->flatMap(fn (array $exercice): array => array_map(
            fn (array $reponse): array => ['type' => $exercice[0], 'payload' => $exercice[1], 'solution' => $exercice[2], 'reponse' => $reponse],
            reponsesDeTest(...$exercice),
        ))
        ->values();

    expect($cas->pluck('type')->unique()->sort()->values()->all())->toBe(collect($typesDemo)->sort()->values()->all());

    $fichier = tempnam(sys_get_temp_dir(), 'parite');
    file_put_contents($fichier, $cas->toJson());
    $execution = Process::path(base_path())->run(['node', 'tests/Feature/Demo/parite.mjs', $fichier]);
    unlink($fichier);

    expect($execution->successful())->toBeTrue($execution->errorOutput());

    foreach (json_decode($execution->output(), true) as $rang => $resultatJs) {
        ['type' => $type, 'payload' => $payload, 'solution' => $solution, 'reponse' => $reponse] = $cas[$rang];
        $attendu = $types->get($type)->grade($payload, $solution, $reponse);
        $contexte = "{$type} : ".json_encode($reponse, JSON_UNESCAPED_UNICODE);

        expect($resultatJs['score'])->toEqualWithDelta($attendu->score, 1e-9, $contexte)
            ->and($resultatJs['correct'])->toBe($attendu->correct, $contexte)
            ->and($resultatJs['feedback'])->toBe($attendu->feedback, $contexte)
            ->and($resultatJs['repondu'])->toBe($types->get($type)->estRepondu($payload, $reponse), $contexte);
    }
});
