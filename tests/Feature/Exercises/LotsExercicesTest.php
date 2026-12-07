<?php

use App\Exercises\SourceExercice;
use App\Exercises\StatutExercice;
use App\Models\Exercise;
use App\Models\Notion;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->dossier = storage_path('framework/testing/lots-'.uniqid());
    $this->notion = Notion::factory()->create(['slug' => 'maths-tables']);
});

afterEach(function () {
    File::deleteDirectory($this->dossier);
});

/**
 * @param  list<array<string, mixed>>  $exercices
 */
function ecrireLot(string $dossier, string $notion, array $exercices): string
{
    $fichier = "{$dossier}/mathematiques/{$notion}.json";
    File::ensureDirectoryExists(dirname($fichier));
    File::put($fichier, json_encode(['exercices' => $exercices], JSON_UNESCAPED_UNICODE));

    return $fichier;
}

/**
 * @return array<string, mixed>
 */
function exerciceDeLot(string $ref, string $question = 'Combien font 7 × 8 ?', int $index = 1): array
{
    return [
        'ref' => $ref,
        'type' => 'qcm',
        'difficulte' => 1,
        'statut' => 'brouillon',
        'payload' => ['question' => $question, 'choix' => ['54', '56', '63']],
        'solution' => ['index' => $index],
        'explication' => '7 × 8 = 56.',
    ];
}

it('importe un lot puis ne change rien au second passage', function () {
    ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01'), exerciceDeLot('maths-tables-02', 'Combien font 8 × 7 ?')]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('2 créé(s), 0 modifié(s), 0 inchangé(s)')
        ->assertSuccessful();

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('0 créé(s), 0 modifié(s), 2 inchangé(s)')
        ->assertSuccessful();

    expect(Exercise::query()->where('ref', 'maths-tables-01')->sole())
        ->notion_id->toBe($this->notion->id)
        ->statut->toBe(StatutExercice::Brouillon)
        ->source->toBe(SourceExercice::Lot)
        ->solution->toBe(['index' => 1]);
});

it('refuse tout le lot quand un exercice ne respecte pas le schéma de son type', function () {
    ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01'), exerciceDeLot('maths-tables-02', 'Combien font 8 × 7 ?', index: 9)]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('maths-tables.json maths-tables-02 : La bonne réponse (index 9) ne fait pas partie des choix')
        ->assertFailed();

    expect(Exercise::count())->toBe(0);
});

it('refuse un lot dont le nom ne correspond à aucune notion', function () {
    ecrireLot($this->dossier, 'maths-inconnue', [exerciceDeLot('maths-inconnue-01')]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('aucune notion « maths-inconnue »')
        ->assertFailed();
});

it('refuse une référence qui ne suit pas le slug de la notion', function () {
    ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('tables-01')]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('La référence doit être de la forme maths-tables-01')
        ->assertFailed();
});

it('refuse deux exercices au contenu identique, à la casse et aux espaces près', function () {
    ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01'), exerciceDeLot('maths-tables-02', 'combien  font 7 × 8 ?')]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('maths-tables-02 : même contenu que maths-tables-01')
        ->assertFailed();

    expect(Exercise::count())->toBe(0);
});

it('signale un énoncé trop long sans bloquer l’import', function () {
    ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01', str_repeat('Combien ', 30).'?')]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('maths-tables-01 : énoncé de 241 caractères')
        ->assertSuccessful();

    expect(Exercise::count())->toBe(1);
});

it('résume en une ligne l’énoncé des types qui n’ont pas de question', function (string $etat, string $enonce) {
    expect(Exercise::factory()->{$etat}()->make()->enonce())->toBe($enonce);
})->with([
    'lecture (le texte n’est pas mesuré)' => ['lectureComprehension', 'Lecture : Le renard'],
    'opération posée' => ['calculPose', 'Pose et calcule : 1 234 + 567'],
    'conjugaison' => ['conjugaisonTableau', 'Conjugue « être » au présent'],
]);

it('n’écrase pas un exercice relu dans l’admin et pas encore exporté, sauf avec --forcer', function () {
    ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01')]);
    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])->assertSuccessful();

    $this->travel(1)->minute();
    $exercice = Exercise::sole();
    $exercice->update(['statut' => StatutExercice::Valide]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('maths-tables-01')
        ->expectsOutputToContain('0 créé(s), 0 modifié(s), 0 inchangé(s)')
        ->assertSuccessful();
    expect($exercice->refresh()->statut)->toBe(StatutExercice::Valide);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier], '--forcer' => true])->assertSuccessful();
    expect($exercice->refresh()->statut)->toBe(StatutExercice::Brouillon);
});

it('exporte la relecture de l’admin dans le lot, que l’import retrouve ensuite inchangé', function () {
    $fichier = ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01')]);
    $this->notion->domain->subject->update(['slug' => 'mathematiques']);
    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])->assertSuccessful();

    $this->travel(1)->minute();
    Exercise::sole()->update(['statut' => StatutExercice::Rejete, 'motif_rejet' => 'Trop facile']);

    $this->artisan('exercices:exporter', ['--dossier' => $this->dossier])->assertSuccessful();

    expect(json_decode(File::get($fichier), true)['exercices'][0])
        ->ref->toBe('maths-tables-01')
        ->statut->toBe('rejete')
        ->motif_rejet->toBe('Trop facile')
        ->payload->toBe(['question' => 'Combien font 7 × 8 ?', 'choix' => ['54', '56', '63']]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->expectsOutputToContain('0 créé(s), 0 modifié(s), 1 inchangé(s)')
        ->assertSuccessful();
});

it('supprime à l’export le lot d’une notion qui n’a plus d’exercice', function () {
    $fichier = ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01')]);
    $this->notion->domain->subject->update(['slug' => 'mathematiques']);

    $this->artisan('exercices:exporter', ['--dossier' => $this->dossier])->assertSuccessful();

    expect(File::exists($fichier))->toBeFalse();
});

it('laisse les exercices des générateurs hors des lots, à l’import comme à l’export', function () {
    $fichier = ecrireLot($this->dossier, 'maths-tables', [exerciceDeLot('maths-tables-01')]);
    $this->notion->domain->subject->update(['slug' => 'mathematiques']);
    $genere = Exercise::factory()->for($this->notion)->create(['ref' => 'maths-tables-gen-abc', 'source' => SourceExercice::Generateur]);

    $this->artisan('exercices:importer', ['chemin' => [$this->dossier]])
        ->doesntExpectOutputToContain($genere->ref)
        ->assertSuccessful();

    $this->artisan('exercices:exporter', ['--dossier' => $this->dossier])->assertSuccessful();

    expect(array_column(json_decode(File::get($fichier), true)['exercices'], 'ref'))->toBe(['maths-tables-01']);
});

it('donne la référence suivante de sa notion à un exercice saisi dans l’admin', function () {
    Exercise::factory()->for($this->notion)->create(['ref' => 'maths-tables-07']);

    expect(Exercise::factory()->for($this->notion)->create()->ref)->toBe('maths-tables-08')
        ->and(Exercise::factory()->for(Notion::factory()->create(['slug' => 'fr-present']))->create()->ref)->toBe('fr-present-01');
});

it('importe toutes les banques du dépôt sans erreur', function () {
    $this->artisan('programme:importer')->assertSuccessful();

    $this->artisan('exercices:importer')->assertSuccessful();

    expect(Exercise::query()->valides()->count())->toBeGreaterThan(0);
});
