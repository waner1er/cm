<?php

namespace App\Console\Commands\Exercices;

use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\RegistreGenerateurs;
use App\Exercises\Types\TexteATrous;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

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
            $this->line("    <fg=gray>Indice : {$exemple->indice}</>");
        }

        return self::SUCCESS;
    }

    private function enonce(ExerciceGenere $exemple): string
    {
        return match ($exemple->type) {
            'qcm' => $exemple->payload['question'].' ['.implode(' | ', $exemple->payload['choix']).']',
            'texte_a_trous' => $exemple->payload['consigne'].' '.$exemple->payload['texte'],
            default => $exemple->payload['question'],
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
            default => $exemple->solution['reponses'][0],
        };
    }
}
