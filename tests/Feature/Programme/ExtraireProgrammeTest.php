<?php

use App\Ai\Agents\ExtracteurProgramme;
use Illuminate\Support\Facades\File;
use Laravel\Ai\Prompts\AgentPrompt;
use Symfony\Component\Yaml\Yaml;

beforeEach(function () {
    $this->dossier = storage_path('framework/testing/extraire-'.uniqid());
    File::ensureDirectoryExists("{$this->dossier}/pdf");
    File::ensureDirectoryExists("{$this->dossier}/yaml");
    config([
        'cm.programme.pdf' => "{$this->dossier}/pdf",
        'cm.programme.yaml' => "{$this->dossier}/yaml",
    ]);
});

afterEach(function () {
    File::deleteDirectory($this->dossier);
});

it('écrit un YAML importable à partir de la réponse de l\'IA', function () {
    File::put("{$this->dossier}/pdf/emc.pdf", '%PDF-1.4 faux');
    ExtracteurProgramme::fake([
        json_decode(File::get(base_path('tests/Fixtures/ai/programme-emc.json')), true),
    ])->preventStrayPrompts();

    $this->artisan('programme:extraire', ['matiere' => 'emc'])
        ->expectsOutputToContain('1 domaine(s), 2 notion(s)')
        ->assertSuccessful();

    ExtracteurProgramme::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('« emc- »'));

    $yaml = Yaml::parseFile("{$this->dossier}/yaml/emc.yaml");
    expect($yaml['matiere'])->toMatchArray(['slug' => 'emc', 'nom' => 'EMC', 'reference_bo' => 'BO du 13 juin 2024'])
        ->and(array_column($yaml['domaines'][0]['notions'], 'slug'))->toBe(['emc-regles-de-vie', 'emc-symboles-de-la-republique']);

    $this->artisan('programme:importer')->assertSuccessful();
    $this->assertDatabaseHas('notions', ['slug' => 'emc-symboles-de-la-republique']);
});

it('n\'écrase pas un YAML déjà présent sans --force', function () {
    File::put("{$this->dossier}/pdf/emc.pdf", '%PDF-1.4 faux');
    File::put("{$this->dossier}/yaml/emc.yaml", 'relu: true');
    ExtracteurProgramme::fake();

    $this->artisan('programme:extraire', ['matiere' => 'emc'])->assertFailed();

    ExtracteurProgramme::assertNeverPrompted();
    expect(File::get("{$this->dossier}/yaml/emc.yaml"))->toBe('relu: true');
});

it('échoue sans PDF', function () {
    ExtracteurProgramme::fake();

    $this->artisan('programme:extraire', ['matiere' => 'emc'])
        ->expectsOutputToContain('Aucun PDF')
        ->assertFailed();

    ExtracteurProgramme::assertNeverPrompted();
});
