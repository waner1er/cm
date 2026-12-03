<?php

namespace App\Console\Commands\Exercices;

use App\Exercises\ExporteurExercices;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('exercices:exporter
    {matiere?* : Slug(s) de matière à exporter. Toutes par défaut.}
    {--dossier= : Dossier des lots (config cm.exercices par défaut)}')]
#[Description('Réécrit les lots JSON d\'exercices depuis la base (après une relecture dans l\'admin).')]
class ExporterCommand extends Command
{
    public function handle(ExporteurExercices $exporteur): int
    {
        $dossier = rtrim($this->option('dossier') ?? config('cm.exercices'), '/');
        $bilan = $exporteur->exporter($dossier, $this->argument('matiere'));

        $this->components->info(sprintf('%d lot(s) écrit(s), %d supprimé(s), dans %s.', count($bilan['ecrits']), count($bilan['supprimes']), $dossier));

        return self::SUCCESS;
    }
}
