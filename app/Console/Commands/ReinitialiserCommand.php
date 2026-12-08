<?php

namespace App\Console\Commands;

use App\Exercises\RegistreGenerateurs;
use App\Exercises\StatutExercice;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\Subject;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

#[Signature('cm:reinitialiser
    {--brouillons : Laisse les exercices non relus en brouillon (par défaut, tout est validé pour être jouable)}
    {--exemples=0 : Nombre d\'exercices à générer d\'avance par notion à générateur et par difficulté}
    {--force : Obligatoire en production}')]
#[Description('Vide la base et la remplit : référentiel, exercices de toutes les matières, parent et profil enfant de test.')]
class ReinitialiserCommand extends Command
{
    use ConfirmableTrait;

    public function handle(RegistreGenerateurs $generateurs): int
    {
        if (! $this->confirmToProceed('Toutes les données (profils, séances, progression) vont être effacées.')) {
            return self::FAILURE;
        }

        $this->components->task('Base vidée et remplie (référentiel, lots d’exercices, profils de test)', function (): bool {
            return $this->callSilently('migrate:fresh', ['--seed' => true, '--force' => true]) === self::SUCCESS;
        });

        if (! $this->option('brouillons')) {
            $maintenant = now();
            $valides = Exercise::query()->where('statut', StatutExercice::Brouillon)
                ->update(['statut' => StatutExercice::Valide, 'updated_at' => $maintenant, 'synchronise_le' => $maintenant]);
            $this->components->twoColumnDetail('Brouillons validés', (string) $valides);
        }

        $exemples = max(0, (int) $this->option('exemples'));

        if ($exemples > 0) {
            $notions = Notion::query()->whereIn('slug', $generateurs->notions())->get();
            $this->components->task("{$exemples} exercices générés d’avance par difficulté dans {$notions->count()} notions", function () use ($notions, $generateurs, $exemples): void {
                foreach ($notions as $notion) {
                    foreach ([1, 2, 3] as $difficulte) {
                        $generateurs->generer($notion, $exemples, difficulte: $difficulte);
                    }
                }
            });
        }

        $this->newLine();
        $this->components->info('Notions jouables par matière');

        foreach (Subject::query()->orderBy('ordre')->get() as $matiere) {
            $notions = Notion::query()->entrainables()->whereRelation('domain', 'subject_id', $matiere->id);
            $this->components->twoColumnDetail($matiere->nom, $notions->count().' notions · '.$notions->whereIn('slug', $generateurs->notions())->count().' à exercices toujours renouvelés');
        }

        $this->newLine();
        $this->components->twoColumnDetail('Exercices validés en base', (string) Exercise::query()->valides()->count());
        $this->components->twoColumnDetail('Connexion parent', 'admin@admin.com / password');
        $this->components->twoColumnDetail('Profil enfant', 'Camille, code 1234');

        return self::SUCCESS;
    }
}
