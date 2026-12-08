<?php

namespace App\Console\Commands\Exercices;

use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\RegistreGenerateurs;
use App\Exercises\Types\CalculPose;
use App\Exercises\Types\ConjugaisonTableau;
use App\Exercises\Types\TexteATrous;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

#[Signature('exercices:generer
    {notion? : Slug de la notion (sans argument : liste des notions qui ont un générateur)}
    {--nombre=6 : Nombre d\'exemples}
    {--difficulte= : 1, 2 ou 3 (difficulté croissante par défaut)}')]
#[Description('Affiche des exemples tirés par un générateur procédural, pour relire leur formulation. N\'enregistre rien.')]
class GenererCommand extends Command
{
    public function handle(RegistreGenerateurs $generateurs): int
    {
        $notion = $this->argument('notion');

        if ($notion === null) {
            $this->components->bulletList($generateurs->notions());

            return self::SUCCESS;
        }

        if ($generateurs->pour($notion) === null) {
            $this->components->error("Aucun générateur pour la notion {$notion}.");

            return self::FAILURE;
        }

        $difficulte = $this->option('difficulte');

        if ($difficulte !== null && ! in_array((int) $difficulte, [1, 2, 3], true)) {
            $this->components->error('La difficulté va de 1 à 3.');

            return self::FAILURE;
        }

        $exemples = $generateurs->tirer($notion, max(1, (int) $this->option('nombre')), difficulte: $difficulte === null ? null : (int) $difficulte);

        foreach ($exemples as $exemple) {
            $this->line("<fg=gray>[{$exemple->difficulte}] {$exemple->type}</> ".$this->enonce($exemple));
            $this->line('    → '.$this->reponse($exemple));
            $this->line("    <fg=gray>{$exemple->explication}</>");

            if ($exemple->indice !== null) {
                $this->line("    <fg=gray>Indice : {$exemple->indice}</>");
            }
        }

        return self::SUCCESS;
    }

    private function enonce(ExerciceGenere $exemple): string
    {
        return match ($exemple->type) {
            'qcm' => $exemple->payload['question'].' ['.implode(' | ', $exemple->payload['choix']).']',
            'texte_a_trous' => $exemple->payload['consigne'].' '.$exemple->payload['texte'],
            'calcul_pose' => $exemple->payload['consigne'].' '.implode(' '.CalculPose::OPERATIONS[$exemple->payload['operation']].' ', $exemple->payload['operandes'])
                .(empty($exemple->payload['virgule_a_placer']) ? '' : ' (virgule à placer)'),
            'conjugaison_tableau' => $exemple->payload['verbe'].' au '.$exemple->payload['temps'],
            'saisie_courte' => $exemple->payload['question'],
            'vrai_faux' => $exemple->payload['affirmation'],
            'bulles' => $exemple->payload['consigne'].' ['.implode(' | ', $exemple->payload['bulles']).']',
            'paires' => $exemple->payload['consigne'],
            'lettres' => $exemple->payload['consigne'].' ['.implode(' ', $exemple->payload['lettres']).']',
            default => $exemple->payload['consigne'].' '.json_encode(Arr::except($exemple->payload, 'consigne'), JSON_UNESCAPED_UNICODE),
        };
    }

    private function reponse(ExerciceGenere $exemple): string
    {
        return match ($exemple->type) {
            'qcm' => $exemple->payload['choix'][$exemple->solution['index']],
            'texte_a_trous' => implode('', array_map(
                fn (string $morceau, ?array $trou): string => $morceau.($trou === null ? '' : $trou[0]),
                TexteATrous::morceaux($exemple->payload['texte']),
                [...$exemple->solution['trous'], null],
            )),
            'calcul_pose' => $exemple->solution['resultat'],
            'conjugaison_tableau' => implode(', ', array_map(
                fn (string $personne, array $formes): string => ConjugaisonTableau::avecPronom($personne, implode(' / ', $formes)),
                $exemple->payload['personnes'],
                $exemple->solution['formes'],
            )),
            'saisie_courte' => $exemple->solution['reponses'][0],
            'vrai_faux' => $exemple->solution['valeur'] ? 'vrai' : 'faux',
            'bulles' => implode(', ', array_map(fn (int $rang): string => $exemple->payload['bulles'][$rang], $exemple->solution['bonnes'])),
            default => json_encode($exemple->solution, JSON_UNESCAPED_UNICODE) ?: '',
        };
    }
}
