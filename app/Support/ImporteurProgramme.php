<?php

namespace App\Support;

use App\Models\Domain;
use App\Models\Notion;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;

/**
 * Synchronise les YAML de `database/programme/` avec les tables subjects / domains / notions.
 *
 * Idempotent : chaque élément est retrouvé par son slug, créé ou mis à jour.
 * Les domaines et notions absents du YAML ne sont supprimés que sur demande.
 */
class ImporteurProgramme
{
    /**
     * @var array{crees: int, modifies: int, inchanges: int, supprimes: int, orphelins: list<string>}
     */
    private array $bilan;

    /**
     * @param  list<string>  $fichiers  Chemins absolus des YAML à importer.
     * @return array{crees: int, modifies: int, inchanges: int, supprimes: int, orphelins: list<string>}
     *
     * @throws ValidationException si un fichier est mal formé (rien n'est écrit).
     */
    public function importer(array $fichiers, bool $supprimerOrphelins = false): array
    {
        $this->bilan = ['crees' => 0, 'modifies' => 0, 'inchanges' => 0, 'supprimes' => 0, 'orphelins' => []];

        $programmes = array_map(fn (string $fichier): array => $this->lire($fichier), $fichiers);
        $this->verifierSlugsUniques($programmes);

        DB::transaction(function () use ($programmes, $supprimerOrphelins): void {
            foreach ($programmes as $programme) {
                $this->synchroniserMatiere($programme, $supprimerOrphelins);
            }
        });

        return $this->bilan;
    }

    /**
     * @return array<string, mixed>
     */
    public function lire(string $fichier): array
    {
        if (! is_file($fichier)) {
            throw new RuntimeException("Fichier introuvable : {$fichier}");
        }

        $donnees = Yaml::parseFile($fichier);

        $validateur = Validator::make(is_array($donnees) ? $donnees : [], $this->regles());
        $validateur->setAttributeNames(['fichier' => basename($fichier)]);

        if ($validateur->fails()) {
            throw ValidationException::withMessages(
                collect($validateur->errors()->all())
                    ->map(fn (string $erreur): string => basename($fichier).' : '.$erreur)
                    ->all()
            );
        }

        return $validateur->validated();
    }

    /**
     * @return array<string, mixed>
     */
    private function regles(): array
    {
        return [
            'matiere' => ['required', 'array'],
            'matiere.slug' => ['required', 'alpha_dash:ascii'],
            'matiere.nom' => ['required', 'string', 'max:255'],
            'matiere.couleur' => ['required', Rule::in(Subject::COULEURS)],
            'matiere.icone' => ['nullable', 'string', 'max:20'],
            'matiere.ordre' => ['required', 'integer', 'min:0'],
            'matiere.reference_bo' => ['nullable', 'string', 'max:255'],
            'domaines' => ['required', 'array', 'min:1'],
            'domaines.*.slug' => ['required', 'alpha_dash:ascii', 'distinct'],
            'domaines.*.nom' => ['required', 'string', 'max:255'],
            'domaines.*.notions' => ['required', 'array', 'min:1'],
            'domaines.*.notions.*.slug' => ['required', 'alpha_dash:ascii', 'distinct'],
            'domaines.*.notions.*.titre' => ['required', 'string', 'max:255'],
            'domaines.*.notions.*.objectifs' => ['required', 'array', 'min:1'],
            'domaines.*.notions.*.objectifs.*' => ['required', 'string'],
            'domaines.*.notions.*.periode_conseillee' => ['nullable', Rule::in(Notion::PERIODES)],
            'domaines.*.notions.*.types_exercices_adaptes' => ['required', 'array', 'min:1'],
            'domaines.*.notions.*.types_exercices_adaptes.*' => [Rule::in(Notion::TYPES_EXERCICES)],
            'domaines.*.notions.*.reference_bo' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Les slugs de notion sont uniques sur tout le référentiel, toutes matières confondues.
     *
     * @param  list<array<string, mixed>>  $programmes
     */
    private function verifierSlugsUniques(array $programmes): void
    {
        $doublons = collect($programmes)
            ->flatMap(fn (array $programme): array => collect($programme['domaines'])->flatMap(fn (array $domaine): array => array_column($domaine['notions'], 'slug'))->all())
            ->duplicates()
            ->unique()
            ->values();

        $matieres = collect($programmes)->pluck('matiere.slug')->duplicates()->unique()->values();

        $erreurs = [
            ...$doublons->map(fn (string $slug): string => "Notion « {$slug} » présente plusieurs fois.")->all(),
            ...$matieres->map(fn (string $slug): string => "Matière « {$slug} » présente dans plusieurs fichiers.")->all(),
        ];

        if ($erreurs !== []) {
            throw ValidationException::withMessages($erreurs);
        }
    }

    /**
     * @param  array<string, mixed>  $programme
     */
    private function synchroniserMatiere(array $programme, bool $supprimerOrphelins): void
    {
        $matiere = $programme['matiere'];

        $subject = $this->enregistrer(Subject::firstOrNew(['slug' => $matiere['slug']]), [
            'nom' => $matiere['nom'],
            'couleur' => $matiere['couleur'],
            'icone' => $matiere['icone'] ?? null,
            'reference_bo' => $matiere['reference_bo'] ?? null,
            'ordre' => $matiere['ordre'],
        ]);

        $notionsGardees = [];

        foreach (array_values($programme['domaines']) as $positionDomaine => $donneesDomaine) {
            $domain = $this->enregistrer(Domain::firstOrNew(['subject_id' => $subject->id, 'slug' => $donneesDomaine['slug']]), [
                'nom' => $donneesDomaine['nom'],
                'ordre' => $positionDomaine + 1,
            ]);

            foreach (array_values($donneesDomaine['notions']) as $positionNotion => $donneesNotion) {
                $this->enregistrer(Notion::firstOrNew(['slug' => $donneesNotion['slug']]), [
                    'domain_id' => $domain->id,
                    'titre' => $donneesNotion['titre'],
                    'objectifs' => array_values($donneesNotion['objectifs']),
                    'periode' => $donneesNotion['periode_conseillee'] ?? null,
                    'types_exercices' => array_values($donneesNotion['types_exercices_adaptes']),
                    'reference_bo' => $donneesNotion['reference_bo'] ?? $matiere['reference_bo'] ?? null,
                    'ordre' => $positionNotion + 1,
                ]);

                $notionsGardees[] = $donneesNotion['slug'];
            }
        }

        $domainesGardes = array_column($programme['domaines'], 'slug');

        $this->traiterOrphelins(
            Notion::query()->whereRelation('domain', 'subject_id', $subject->id)->whereNotIn('slug', $notionsGardees)->get(),
            fn (Notion $notion): string => "notion {$subject->slug}/{$notion->slug}",
            $supprimerOrphelins,
        );

        $this->traiterOrphelins(
            $subject->domains()->whereNotIn('slug', $domainesGardes)->get(),
            fn (Domain $domain): string => "domaine {$subject->slug}/{$domain->slug}",
            $supprimerOrphelins,
        );
    }

    /**
     * @template TModel of Subject|Domain|Notion
     *
     * @param  TModel  $modele
     * @param  array<string, mixed>  $attributs
     * @return TModel
     */
    private function enregistrer(Subject|Domain|Notion $modele, array $attributs): Subject|Domain|Notion
    {
        $existait = $modele->exists;
        $modele->fill($attributs);

        if (! $existait) {
            $this->bilan['crees']++;
        } elseif ($modele->isDirty()) {
            $this->bilan['modifies']++;
        } else {
            $this->bilan['inchanges']++;
        }

        $modele->save();

        return $modele;
    }

    /**
     * @param  iterable<Domain|Notion>  $orphelins
     * @param  callable(mixed): string  $libelle
     */
    private function traiterOrphelins(iterable $orphelins, callable $libelle, bool $supprimer): void
    {
        foreach ($orphelins as $orphelin) {
            if ($supprimer) {
                $orphelin->delete();
                $this->bilan['supprimes']++;
            } else {
                $this->bilan['orphelins'][] = $libelle($orphelin);
            }
        }
    }
}
