<?php

namespace App\Console\Commands\Exercices;

use App\Exercises\ImporteurExercices;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RuntimeException;

#[Signature('exercices:importer
    {chemin?* : Lots JSON ou dossiers à importer (config cm.exercices par défaut)}
    {--forcer : Écrase aussi les exercices modifiés dans l\'admin depuis le dernier export}')]
#[Description('Charge les lots d\'exercices (database/exercices/{matiere}/{notion}.json) en base, de façon idempotente.')]
class ImporterCommand extends Command
{
    public function handle(ImporteurExercices $importeur): int
    {
        $fichiers = $this->fichiers();

        if ($fichiers === []) {
            $this->components->warn('Aucun lot JSON à importer.');

            return self::SUCCESS;
        }

        try {
            $bilan = $importeur->importer($fichiers, (bool) $this->option('forcer'));
        } catch (ValidationException $exception) {
            $this->components->error('Import annulé, rien n\'a été écrit :');
            $this->components->bulletList(collect($exception->errors())->flatten()->all());

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            '%d lot(s) importé(s) : %d créé(s), %d modifié(s), %d inchangé(s).',
            count($fichiers), $bilan['crees'], $bilan['modifies'], $bilan['inchanges'],
        ));

        if ($bilan['conflits'] !== []) {
            $this->components->warn('Modifiés dans l\'admin depuis le dernier export, non écrasés (lancer exercices:exporter, ou --forcer) :');
            $this->components->bulletList($bilan['conflits']);
        }

        if ($bilan['orphelins'] !== []) {
            $this->components->warn('En base mais absents des lots (à exporter ou à supprimer) :');
            $this->components->bulletList($bilan['orphelins']);
        }

        if ($bilan['avertissements'] !== []) {
            $this->components->warn('À relire :');
            $this->components->bulletList($bilan['avertissements']);
        }

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function fichiers(): array
    {
        $chemins = $this->argument('chemin') ?: [config('cm.exercices')];
        $fichiers = [];

        foreach ($chemins as $chemin) {
            if (is_dir($chemin)) {
                array_push($fichiers, ...(glob(rtrim($chemin, '/').'/{,*/}*.json', GLOB_BRACE) ?: []));
            } else {
                $fichiers[] = $chemin;
            }
        }

        $fichiers = array_values(array_unique($fichiers));
        sort($fichiers);

        return $fichiers;
    }
}
