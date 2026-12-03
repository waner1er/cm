<?php

namespace App\Console\Commands\Programme;

use App\Support\ImporteurProgramme;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use RuntimeException;

#[Signature('programme:importer
    {matiere?* : Slug(s) de matière à importer (nom du fichier sans .yaml). Toutes par défaut.}
    {--supprimer : Supprime les domaines et notions absents du YAML}
    {--dossier= : Dossier des YAML (config cm.programme.yaml par défaut)}')]
#[Description('Synchronise le référentiel (database/programme/*.yaml) avec la base, de façon idempotente.')]
class ImporterCommand extends Command
{
    public function handle(ImporteurProgramme $importeur): int
    {
        $fichiers = $this->fichiers();

        if ($fichiers === []) {
            $this->components->warn('Aucun fichier YAML à importer.');

            return self::SUCCESS;
        }

        try {
            $bilan = $importeur->importer($fichiers, (bool) $this->option('supprimer'));
        } catch (ValidationException $exception) {
            $this->components->error('Import annulé, rien n\'a été écrit :');
            $this->components->bulletList(collect($exception->errors())->flatten()->all());

            return self::FAILURE;
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info(sprintf(
            '%d fichier(s) importé(s) : %d créé(s), %d modifié(s), %d inchangé(s), %d supprimé(s).',
            count($fichiers), $bilan['crees'], $bilan['modifies'], $bilan['inchanges'], $bilan['supprimes'],
        ));

        if ($bilan['orphelins'] !== []) {
            $this->components->warn('Absents du YAML mais encore en base (relancer avec --supprimer pour les retirer) :');
            $this->components->bulletList($bilan['orphelins']);
        }

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function fichiers(): array
    {
        $dossier = rtrim($this->option('dossier') ?? config('cm.programme.yaml'), '/');
        $matieres = $this->argument('matiere');

        if ($matieres !== []) {
            return array_map(fn (string $slug): string => "{$dossier}/{$slug}.yaml", $matieres);
        }

        $fichiers = glob("{$dossier}/*.yaml") ?: [];
        sort($fichiers);

        return $fichiers;
    }
}
