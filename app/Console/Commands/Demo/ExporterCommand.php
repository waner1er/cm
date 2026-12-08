<?php

namespace App\Console\Commands\Demo;

use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\RegistreGenerateurs;
use App\Exercises\RegistreTypes;
use App\Models\Exercise;
use App\Models\Notion;
use App\Models\Subject;
use App\Support\Univers;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use RuntimeException;

#[Signature('demo:exporter
    {--dossier= : Dossier de sortie (docs/ par défaut, servi tel quel par GitHub Pages)}
    {--rediges=12 : Exercices rédigés et validés pris au hasard par notion}
    {--generes=6 : Exercices tirés par les générateurs, par notion et par difficulté}')]
#[Description('Exporte la démo jouable sans compte (mode visiteur) en site statique, pour GitHub Pages.')]
class ExporterCommand extends Command
{
    /**
     * Types jouables dans la démo : ceux que resources/js/demo/correction.js sait corriger.
     * Le dessin libre (corrigé par le parent), la géométrie, les cartes, la droite graduée, les opérations posées,
     * l'écoute et la lecture restent dans l'application.
     */
    public const TYPES = [
        'qcm', 'vrai_faux', 'saisie_courte', 'texte_a_trous', 'appariement', 'classement', 'conjugaison_tableau',
        'bulles', 'paires', 'lettres', 'monnaie', 'horloge', 'tablette', 'carre_magique', 'pyramide', 'compte_est_bon',
        'programmation',
    ];

    public function handle(RegistreTypes $types, RegistreGenerateurs $generateurs): int
    {
        $dossier = rtrim($this->option('dossier') ?: base_path('docs'), '/');
        $manifeste = public_path('build/manifest.json');

        if (! File::exists($manifeste)) {
            $this->components->error('Lance d’abord « npm run build » : la démo reprend les fichiers compilés.');

            return self::FAILURE;
        }

        File::deleteDirectory($dossier);
        File::ensureDirectoryExists("{$dossier}/donnees");
        File::ensureDirectoryExists("{$dossier}/assets");

        // Chemins relatifs : le site peut être servi depuis https://compte.github.io/depot/.
        URL::useAssetOrigin('.');

        try {
            $matieres = $this->exporterMatieres($dossier, $types, $generateurs);
            [$styles, $script] = $this->copierAssets($dossier, json_decode(File::get($manifeste), true));
        } finally {
            URL::useAssetOrigin(null);
        }

        File::copyDirectory(public_path('images/hamster'), "{$dossier}/images/hamster");
        File::ensureDirectoryExists("{$dossier}/fonts");

        foreach (File::glob(public_path('fonts/*.woff2')) as $police) {
            File::copy($police, "{$dossier}/fonts/".basename($police));
        }

        File::copyDirectory(public_path('fonts/licences'), "{$dossier}/fonts/licences");
        File::put("{$dossier}/.nojekyll", '');

        URL::useAssetOrigin('.');
        File::put("{$dossier}/index.html", view('demo.index', [
            'titre' => config('app.name'),
            'univers' => Univers::defaut(),
            'matieres' => $matieres,
            'styles' => $styles,
            'script' => $script,
        ])->render());
        URL::useAssetOrigin(null);

        $this->components->info("Démo exportée dans {$dossier}.");
        $this->components->twoColumnDetail('Exercices', (string) array_sum(array_column($matieres, 'exercices')));
        $this->components->twoColumnDetail('Essai en local', 'php -S localhost:8080 -t '.$dossier);

        return self::SUCCESS;
    }

    /**
     * Un fichier donnees/{matiere}.json par matière ; renvoie le catalogue affiché à l'accueil.
     *
     * @return list<array{slug: string, nom: string, court: string, code: ?string, abreviation: string, notions: int, exercices: int}>
     */
    private function exporterMatieres(string $dossier, RegistreTypes $types, RegistreGenerateurs $generateurs): array
    {
        $catalogue = [];

        foreach (Subject::query()->orderBy('ordre')->get() as $matiere) {
            $notions = Notion::query()->entrainables()
                ->whereRelation('domain', 'subject_id', $matiere->id)
                ->with('domain')
                ->get()
                ->sortBy(fn (Notion $notion): array => [$notion->domain->ordre, $notion->ordre])
                ->values();

            $gardees = [];
            $exercices = [];

            foreach ($notions as $notion) {
                $lot = $this->exercicesDe($notion, $generateurs)
                    ->map(fn (array $exercice): array => [...$exercice, 'n' => count($gardees)] + $this->rendre($types, $exercice));

                if ($lot->isEmpty()) {
                    continue;
                }

                $gardees[] = ['slug' => $notion->slug, 'titre' => $notion->titre];
                array_push($exercices, ...$lot->all());
            }

            if ($exercices === []) {
                continue;
            }

            File::put("{$dossier}/donnees/{$matiere->slug}.json", json_encode(
                ['notions' => $gardees, 'exercices' => $exercices],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            ));

            $catalogue[] = [
                'slug' => $matiere->slug,
                'nom' => $matiere->nom,
                'court' => $matiere->nomCourt(),
                'code' => $matiere->code(),
                'abreviation' => $matiere->abreviation(),
                'notions' => count($gardees),
                'exercices' => count($exercices),
            ];
            $this->components->twoColumnDetail($matiere->nom, count($gardees).' notions · '.count($exercices).' exercices');
        }

        return $catalogue;
    }

    /**
     * Exercices rédigés validés (au hasard) et tirages des générateurs à chaque difficulté.
     *
     * @return Collection<int, array{t: string, d: int, p: array<string, mixed>, s: array<string, mixed>, e: ?string, i: ?string}>
     */
    private function exercicesDe(Notion $notion, RegistreGenerateurs $generateurs): Collection
    {
        $rediges = $notion->exercises()->valides()->rediges()
            ->whereIn('type', self::TYPES)
            ->inRandomOrder()
            ->limit(max(0, (int) $this->option('rediges')))
            ->get()
            ->map(fn (Exercise $exercice): array => [
                't' => $exercice->type,
                'd' => $exercice->difficulte,
                'p' => $exercice->payload,
                's' => $exercice->solution,
                'e' => $exercice->explication,
                'i' => $exercice->indice,
            ]);

        $generes = collect();

        if ($generateurs->generateurs($notion->slug) !== [] && (int) $this->option('generes') > 0) {
            foreach ([1, 2, 3] as $difficulte) {
                $generes->push(...array_map(fn (ExerciceGenere $genere): array => [
                    't' => $genere->type,
                    'd' => $genere->difficulte,
                    'p' => $genere->payload,
                    's' => $genere->solution,
                    'e' => $genere->explication,
                    'i' => $genere->indice,
                ], $generateurs->tirer($notion->slug, (int) $this->option('generes'), difficulte: $difficulte)));
            }
        }

        return $rediges->concat($generes->filter(fn (array $exercice): bool => in_array($exercice['t'], self::TYPES, true)))->values();
    }

    /**
     * HTML de saisie (champs `wire:model` changés en `data-modele`) et HTML corrigé (réponse attendue).
     *
     * @param  array{t: string, p: array<string, mixed>, s: array<string, mixed>}  $exercice
     * @return array{h: string, c: string}
     */
    private function rendre(RegistreTypes $types, array $exercice): array
    {
        $gabarit = '<x-dynamic-component :component="$composant" :payload="$payload" :modele="$modele" :solution="$solution" :reponse="[]" />';
        $donnees = ['composant' => $types->get($exercice['t'])->component(), 'payload' => $exercice['p']];

        $saisie = Blade::render($gabarit, [...$donnees, 'modele' => 'reponse', 'solution' => null]);
        $corrige = Blade::render($gabarit, [...$donnees, 'modele' => null, 'solution' => $exercice['s']]);

        return [
            'h' => self::compacter(str_replace('wire:model="reponse.', 'data-modele="reponse.', $saisie)),
            'c' => self::compacter($corrige),
        ];
    }

    private static function compacter(string $html): string
    {
        return trim(preg_replace(['/<!--.*?-->/s', '/>\s+</', '/\s{2,}/'], ['', '> <', ' '], $html) ?? $html);
    }

    /**
     * Copie la feuille de style de l'application et le module de la démo (avec ses morceaux partagés).
     *
     * @param  array<string, array{file: string, imports?: list<string>, css?: list<string>}>  $manifeste
     * @return array{0: list<string>, 1: string}
     */
    private function copierAssets(string $dossier, array $manifeste): array
    {
        $entree = $manifeste['resources/js/demo/demo.js'] ?? throw new RuntimeException('Le module de la démo manque au build : relance « npm run build ».');
        $fichiers = [$manifeste['resources/css/app.css']['file'], ...($entree['css'] ?? [])];
        $aVisiter = [$entree];

        while ($morceau = array_pop($aVisiter)) {
            $fichiers[] = $morceau['file'];

            foreach ($morceau['imports'] ?? [] as $cle) {
                if (! in_array($manifeste[$cle]['file'], $fichiers, true)) {
                    $aVisiter[] = $manifeste[$cle];
                }
            }
        }

        foreach (array_unique($fichiers) as $fichier) {
            $contenu = File::get(public_path("build/{$fichier}"));
            $contenu = str_ends_with($fichier, '.css')
                ? str_replace(['url(/fonts/', "url('/fonts/", 'url("/fonts/'], ['url(../fonts/', "url('../fonts/", 'url("../fonts/'], $contenu)
                : str_replace('"/build/assets/', '"./', $contenu);
            File::put("{$dossier}/assets/".basename($fichier), $contenu);
        }

        $styles = array_map(fn (string $fichier): string => 'assets/'.basename($fichier), [$manifeste['resources/css/app.css']['file'], ...($entree['css'] ?? [])]);

        return [$styles, 'assets/'.basename($entree['file'])];
    }
}
