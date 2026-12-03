<?php

use App\Models\Domain;
use App\Models\Notion;
use App\Models\Subject;
use Illuminate\Support\Facades\File;
use Symfony\Component\Yaml\Yaml;

beforeEach(function () {
    $this->dossier = storage_path('framework/testing/programme-'.uniqid());
    File::ensureDirectoryExists($this->dossier);
});

afterEach(function () {
    File::deleteDirectory($this->dossier);
});

/**
 * @param  array<string, mixed>  $surcharges
 * @return array<string, mixed>
 */
function programmeMaths(array $surcharges = []): array
{
    return array_replace_recursive([
        'matiere' => [
            'slug' => 'mathematiques',
            'nom' => 'Mathématiques',
            'couleur' => 'bleu',
            'icone' => '📐',
            'ordre' => 2,
            'reference_bo' => 'BO n° 16 du 17 avril 2025',
        ],
        'domaines' => [
            [
                'slug' => 'nombres-et-calcul',
                'nom' => 'Nombres et calcul',
                'notions' => [
                    [
                        'slug' => 'maths-fractions-simples',
                        'titre' => 'Fractions simples',
                        'objectifs' => ['Comparer deux fractions de même dénominateur'],
                        'periode_conseillee' => 'P2',
                        'types_exercices_adaptes' => ['qcm', 'droite_graduee'],
                    ],
                    [
                        'slug' => 'maths-nombres-decimaux',
                        'titre' => 'Nombres décimaux',
                        'objectifs' => ['Lire et écrire un nombre décimal'],
                        'periode_conseillee' => 'P3',
                        'types_exercices_adaptes' => ['saisie_courte'],
                    ],
                ],
            ],
        ],
    ], $surcharges);
}

function ecrireProgramme(string $dossier, array $programme): void
{
    File::put("{$dossier}/{$programme['matiere']['slug']}.yaml", Yaml::dump($programme, 10, 2));
}

it('importe une matière avec ses domaines et notions', function () {
    ecrireProgramme($this->dossier, programmeMaths());

    $this->artisan('programme:importer', ['--dossier' => $this->dossier])->assertSuccessful();

    $subject = Subject::firstWhere('slug', 'mathematiques');
    expect($subject->nom)->toBe('Mathématiques')
        ->and($subject->domains)->toHaveCount(1)
        ->and($subject->notions)->toHaveCount(2);

    $notion = Notion::firstWhere('slug', 'maths-nombres-decimaux');
    expect($notion->objectifs)->toBe(['Lire et écrire un nombre décimal'])
        ->and($notion->types_exercices)->toBe(['saisie_courte'])
        ->and($notion->periode)->toBe('P3')
        ->and($notion->ordre)->toBe(2)
        ->and($notion->reference_bo)->toBe('BO n° 16 du 17 avril 2025');
});

it('est idempotent : un second import ne crée rien et garde les identifiants', function () {
    ecrireProgramme($this->dossier, programmeMaths());

    $this->artisan('programme:importer', ['--dossier' => $this->dossier])->assertSuccessful();
    $idNotion = Notion::firstWhere('slug', 'maths-fractions-simples')->id;

    $this->artisan('programme:importer', ['--dossier' => $this->dossier])
        ->expectsOutputToContain('0 créé(s), 0 modifié(s), 4 inchangé(s)')
        ->assertSuccessful();

    expect(Subject::count())->toBe(1)
        ->and(Domain::count())->toBe(1)
        ->and(Notion::count())->toBe(2)
        ->and(Notion::firstWhere('slug', 'maths-fractions-simples')->id)->toBe($idNotion);
});

it('met à jour une notion modifiée dans le YAML', function () {
    ecrireProgramme($this->dossier, programmeMaths());
    $this->artisan('programme:importer', ['--dossier' => $this->dossier]);

    ecrireProgramme($this->dossier, programmeMaths(['domaines' => [['notions' => [['titre' => 'Fractions']]]]]));
    $this->artisan('programme:importer', ['--dossier' => $this->dossier])
        ->expectsOutputToContain('1 modifié(s)')
        ->assertSuccessful();

    expect(Notion::firstWhere('slug', 'maths-fractions-simples')->titre)->toBe('Fractions');
});

it('signale les notions retirées du YAML sans les supprimer, sauf avec --supprimer', function () {
    ecrireProgramme($this->dossier, programmeMaths());
    $this->artisan('programme:importer', ['--dossier' => $this->dossier]);

    $programme = programmeMaths();
    array_pop($programme['domaines'][0]['notions']);
    ecrireProgramme($this->dossier, $programme);

    $this->artisan('programme:importer', ['--dossier' => $this->dossier])
        ->expectsOutputToContain('notion mathematiques/maths-nombres-decimaux')
        ->assertSuccessful();
    expect(Notion::where('slug', 'maths-nombres-decimaux')->exists())->toBeTrue();

    $this->artisan('programme:importer', ['--dossier' => $this->dossier, '--supprimer' => true])
        ->expectsOutputToContain('1 supprimé(s)')
        ->assertSuccessful();
    expect(Notion::where('slug', 'maths-nombres-decimaux')->exists())->toBeFalse();
});

it('refuse un YAML invalide sans rien écrire', function () {
    ecrireProgramme($this->dossier, programmeMaths(['domaines' => [['notions' => [['periode_conseillee' => 'P9', 'types_exercices_adaptes' => ['inconnu']]]]]]));

    $this->artisan('programme:importer', ['--dossier' => $this->dossier])
        ->expectsOutputToContain('mathematiques.yaml')
        ->assertFailed();

    expect(Subject::count())->toBe(0);
});

it('refuse un slug de notion présent dans deux matières', function () {
    ecrireProgramme($this->dossier, programmeMaths());
    ecrireProgramme($this->dossier, programmeMaths(['matiere' => ['slug' => 'francais', 'nom' => 'Français']]));

    $this->artisan('programme:importer', ['--dossier' => $this->dossier])
        ->expectsOutputToContain('maths-fractions-simples')
        ->assertFailed();

    expect(Subject::count())->toBe(0);
});
