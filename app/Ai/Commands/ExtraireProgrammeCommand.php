<?php

namespace App\Ai\Commands;

use App\Ai\Agents\ExtracteurProgramme;
use App\Support\ImporteurProgramme;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Laravel\Ai\Files\Document;
use Symfony\Component\Yaml\Yaml;

/**
 * Développement uniquement : enregistrée par AppServiceProvider si laravel/ai est installé.
 */
#[Signature('programme:extraire
    {matiere : Slug de la matière (francais, mathematiques, histoire-geographie, sciences-technologie, anglais, emc, arts)}
    {--force : Écrase le YAML existant (qui a peut-être été relu à la main)}')]
#[Description('Propose le YAML du référentiel CM1 d\'une matière à partir de son PDF officiel (IA, à relire).')]
class ExtraireProgrammeCommand extends Command
{
    /**
     * Réglages d'affichage de chaque matière, hors du périmètre de l'IA.
     *
     * @var array<string, array{nom: string, prefixe: string, couleur: string, icone: string, ordre: int}>
     */
    public const MATIERES = [
        'francais' => ['nom' => 'Français', 'prefixe' => 'fr', 'couleur' => 'rouge', 'icone' => '📖', 'ordre' => 1],
        'mathematiques' => ['nom' => 'Mathématiques', 'prefixe' => 'maths', 'couleur' => 'bleu', 'icone' => '📐', 'ordre' => 2],
        'histoire-geographie' => ['nom' => 'Histoire-géographie', 'prefixe' => 'hg', 'couleur' => 'orange', 'icone' => '🗺️', 'ordre' => 3],
        'sciences-technologie' => ['nom' => 'Sciences et technologie', 'prefixe' => 'sciences', 'couleur' => 'vert', 'icone' => '🔬', 'ordre' => 4],
        'anglais' => ['nom' => 'Anglais', 'prefixe' => 'en', 'couleur' => 'violet', 'icone' => '🇬🇧', 'ordre' => 5],
        'emc' => ['nom' => 'EMC', 'prefixe' => 'emc', 'couleur' => 'jaune', 'icone' => '🤝', 'ordre' => 6],
        'arts' => ['nom' => 'Arts', 'prefixe' => 'arts', 'couleur' => 'rose', 'icone' => '🎨', 'ordre' => 7],
    ];

    public function handle(ImporteurProgramme $importeur): int
    {
        $slug = $this->argument('matiere');
        $matiere = self::MATIERES[$slug] ?? null;

        if ($matiere === null) {
            $this->components->error("Matière inconnue : {$slug}. Choix : ".implode(', ', array_keys(self::MATIERES)));

            return self::FAILURE;
        }

        $pdfs = glob(config('cm.programme.pdf')."/{$slug}*.pdf") ?: [];

        if ($pdfs === []) {
            $this->components->error("Aucun PDF trouvé : déposer storage/app/programmes/{$slug}.pdf (ou {$slug}-*.pdf).");

            return self::FAILURE;
        }

        $cible = config('cm.programme.yaml')."/{$slug}.yaml";

        if (File::exists($cible) && ! $this->option('force')) {
            $this->components->error("{$cible} existe déjà (peut-être relu). Relancer avec --force pour l'écraser.");

            return self::FAILURE;
        }

        $this->components->info('Lecture de '.implode(', ', array_map('basename', $pdfs)).'…');

        $reponse = (new ExtracteurProgramme)->prompt(
            "Matière : {$matiere['nom']}. Préfixe des slugs de notion : « {$matiere['prefixe']}- ». Extrais le référentiel CM1 du ou des textes joints.",
            attachments: array_map(fn (string $pdf): Document => Document::fromPath($pdf), $pdfs),
        );

        $programme = [
            'matiere' => [
                'slug' => $slug,
                'nom' => $matiere['nom'],
                'couleur' => $matiere['couleur'],
                'icone' => $matiere['icone'],
                'ordre' => $matiere['ordre'],
                'reference_bo' => $reponse['reference_bo'],
            ],
            'domaines' => array_map(fn (array $domaine): array => [
                ...$domaine,
                'notions' => array_map(fn (array $notion): array => [
                    ...$notion,
                    'slug' => str_starts_with($notion['slug'], "{$matiere['prefixe']}-") ? $notion['slug'] : "{$matiere['prefixe']}-{$notion['slug']}",
                ], $domaine['notions']),
            ], $reponse['domaines']),
        ];

        File::ensureDirectoryExists(dirname($cible));
        File::put($cible, sprintf(
            "# Brouillon généré par IA le %s à partir de %s — À RELIRE avant import.\n%s",
            now()->format('d/m/Y'),
            implode(', ', array_map('basename', $pdfs)),
            Yaml::dump($programme, 10, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK),
        ));

        $nombreNotions = array_sum(array_map(fn (array $domaine): int => count($domaine['notions']), $programme['domaines']));
        $this->components->info(sprintf(
            '%s écrit : %d domaine(s), %d notion(s). Tokens : %d en entrée, %d en sortie.',
            basename($cible),
            count($programme['domaines']),
            $nombreNotions,
            $reponse->usage->inputTokens,
            $reponse->usage->outputTokens,
        ));

        try {
            $importeur->lire($cible);
        } catch (ValidationException $exception) {
            $this->components->warn('Le YAML ne passe pas encore la validation de l\'import, à corriger pendant la relecture :');
            $this->components->bulletList(collect($exception->errors())->flatten()->all());
        }

        return self::SUCCESS;
    }
}
