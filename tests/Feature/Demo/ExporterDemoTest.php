<?php

use App\Console\Commands\Demo\ExporterCommand;
use App\Models\Exercise;
use App\Models\Notion;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->public = sys_get_temp_dir().'/demo-public-'.uniqid();
    $this->sortie = sys_get_temp_dir().'/demo-sortie-'.uniqid();

    File::ensureDirectoryExists("{$this->public}/build/assets");
    File::ensureDirectoryExists("{$this->public}/images/hamster");
    File::ensureDirectoryExists("{$this->public}/fonts/licences");
    File::put("{$this->public}/build/manifest.json", json_encode([
        'resources/css/app.css' => ['file' => 'assets/app-1.css'],
        'resources/js/demo/demo.js' => ['file' => 'assets/demo-1.js', 'imports' => ['_partage.js']],
        '_partage.js' => ['file' => 'assets/partage-1.js'],
    ]));
    File::put("{$this->public}/build/assets/app-1.css", '@font-face{src:url(/fonts/andika.woff2)}');
    File::put("{$this->public}/build/assets/demo-1.js", 'import "./partage-1.js";');
    File::put("{$this->public}/build/assets/partage-1.js", '');
    File::put("{$this->public}/images/hamster/neutre.webp", '');
    File::put("{$this->public}/fonts/andika.woff2", '');

    app()->usePublicPath($this->public);
});

afterEach(function () {
    File::deleteDirectory($this->public);
    File::deleteDirectory($this->sortie);
});

it('exporte un site statique jouable sans compte, avec les seuls types corrigés dans le navigateur', function () {
    $notion = Notion::factory()->create(['slug' => 'maths-faits-numeriques', 'titre' => 'Faits numériques']);
    Exercise::factory()->for($notion)->create();
    Exercise::factory()->for($notion)->saisieCourte()->create();
    Exercise::factory()->for($notion)->dessinLibre()->create();
    Exercise::factory()->for($notion)->brouillon()->create();

    $this->artisan('demo:exporter', ['--dossier' => $this->sortie, '--generes' => 2])->assertSuccessful();

    $matiere = $notion->domain->subject->slug;
    $donnees = json_decode(File::get("{$this->sortie}/donnees/{$matiere}.json"), true);
    $types = array_unique(array_column($donnees['exercices'], 't'));

    expect($donnees['notions'])->toBe([['slug' => 'maths-faits-numeriques', 'titre' => 'Faits numériques']])
        ->and(count($donnees['exercices']))->toBe(2 + 3 * 2)
        ->and($types)->not->toContain('dessin_libre')
        ->and(array_diff($types, ExporterCommand::TYPES))->toBe([])
        ->and(implode('', array_column($donnees['exercices'], 'h')))->toContain('data-modele="reponse.')->not->toContain('wire:model')
        ->and(File::get("{$this->sortie}/index.html"))->toContain('src="assets/demo-1.js"', 'href="assets/app-1.css"', 'livewireScriptConfig', 'data-decor="explorateurs"', 'data-decor="inventeurs"')->not->toContain('http')
        ->and(File::get("{$this->sortie}/assets/app-1.css"))->toContain('url(../fonts/andika.woff2)')
        ->and(File::exists("{$this->sortie}/assets/partage-1.js"))->toBeTrue()
        ->and(File::exists("{$this->sortie}/images/hamster/neutre.webp"))->toBeTrue()
        ->and(File::exists("{$this->sortie}/.nojekyll"))->toBeTrue();
});

it('demande de compiler les fichiers avant d’exporter', function () {
    File::delete("{$this->public}/build/manifest.json");

    $this->artisan('demo:exporter', ['--dossier' => $this->sortie])
        ->expectsOutputToContain('npm run build')
        ->assertFailed();
});
