<?php

namespace App\Exercises;

use App\Models\Exercise;
use App\Models\Notion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Charge les lots JSON de `database/exercices/{matiere}/{notion}.json` dans la table exercises.
 *
 * Idempotent par `ref`. Un lot qui contient une erreur est refusé en entier, et rien n'est écrit.
 * Un exercice modifié dans l'admin depuis la dernière synchronisation n'est pas écrasé (sauf `forcer`).
 */
class ImporteurExercices
{
    /**
     * Au-delà, l'énoncé est signalé comme trop long pour un enfant de CM1.
     */
    public const LONGUEUR_MAX_ENONCE = 200;

    public function __construct(private RegistreTypes $registre) {}

    /**
     * @param  list<string>  $fichiers  Chemins des lots JSON.
     * @return array{crees: int, modifies: int, inchanges: int, conflits: list<string>, orphelins: list<string>, avertissements: list<string>}
     *
     * @throws ValidationException si un lot est invalide (rien n'est écrit).
     */
    public function importer(array $fichiers, bool $forcer = false): array
    {
        $lots = array_map(fn (string $fichier): array => $this->lire($fichier), $fichiers);
        $this->verifierUnicite($lots);

        $bilan = ['crees' => 0, 'modifies' => 0, 'inchanges' => 0, 'conflits' => [], 'orphelins' => [], 'avertissements' => []];

        DB::transaction(function () use ($lots, $forcer, &$bilan): void {
            foreach ($lots as $lot) {
                foreach ($lot['exercices'] as $donnees) {
                    $this->synchroniser($lot['notion'], $donnees, $forcer, $bilan);
                    array_push($bilan['avertissements'], ...$this->avertissements($donnees));
                }

                $refs = array_column($lot['exercices'], 'ref');
                $orphelins = $lot['notion']->exercises()->rediges()->whereNotIn('ref', $refs)->pluck('ref')->all();
                array_push($bilan['orphelins'], ...$orphelins);
            }
        });

        return $bilan;
    }

    /**
     * Lit et valide un lot : structure, schéma de chaque type, cohérence contenu/solution.
     *
     * @return array{notion: Notion, exercices: list<array<string, mixed>>}
     *
     * @throws ValidationException
     */
    public function lire(string $fichier): array
    {
        if (! is_file($fichier)) {
            throw new RuntimeException("Fichier introuvable : {$fichier}");
        }

        $nom = basename($fichier);
        $slug = basename($fichier, '.json');
        $notion = Notion::query()->where('slug', $slug)->first();
        $donnees = json_decode((string) file_get_contents($fichier), true);

        if ($notion === null) {
            throw ValidationException::withMessages(["{$nom} : aucune notion « {$slug} » (le nom du fichier doit être le slug d'une notion)."]);
        }

        if (! is_array($donnees)) {
            throw ValidationException::withMessages(["{$nom} : JSON invalide (".json_last_error_msg().').']);
        }

        $validateur = Validator::make($donnees, [
            'exercices' => ['required', 'array', 'min:1'],
            'exercices.*.ref' => ['required', 'string', 'max:120', 'distinct', 'regex:/^'.preg_quote($slug, '/').'-\d+$/'],
            'exercices.*.type' => ['required', Rule::in(array_keys($this->registre->options()))],
            'exercices.*.difficulte' => ['required', 'integer', 'between:1,3'],
            'exercices.*.statut' => ['required', Rule::enum(StatutExercice::class)],
            'exercices.*.motif_rejet' => ['nullable', 'string', 'max:255'],
            'exercices.*.payload' => ['required', 'array'],
            'exercices.*.solution' => ['present', 'array'],
            'exercices.*.explication' => ['nullable', 'string', 'max:1000'],
            'exercices.*.indice' => ['nullable', 'string', 'max:500'],
        ], [
            'exercices.*.ref.regex' => "La référence doit être de la forme {$slug}-01.",
        ]);

        if ($validateur->fails()) {
            throw ValidationException::withMessages(
                collect($validateur->errors()->all())->map(fn (string $erreur): string => "{$nom} : {$erreur}")->all()
            );
        }

        $exercices = array_values($validateur->validated()['exercices']);
        $erreurs = [];

        foreach ($exercices as $exercice) {
            foreach ($this->registre->valider($exercice['type'], $exercice['payload'], $exercice['solution']) as $erreur) {
                $erreurs[] = "{$nom} {$exercice['ref']} : {$erreur}";
            }
        }

        if ($erreurs !== []) {
            throw ValidationException::withMessages($erreurs);
        }

        return ['notion' => $notion, 'exercices' => $exercices];
    }

    /**
     * Empreinte du contenu d'un exercice, insensible à la casse et aux espaces : sert à repérer les doublons.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function empreinte(string $type, array $payload): string
    {
        $normaliser = function (mixed $valeur) use (&$normaliser): mixed {
            return match (true) {
                is_array($valeur) => array_map($normaliser, $valeur),
                is_string($valeur) => Str::of($valeur)->lower()->squish()->toString(),
                default => $valeur,
            };
        };

        return sha1($type.json_encode($normaliser($payload)));
    }

    /**
     * Références uniques entre les lots, et pas deux exercices au contenu identique
     * (ni entre eux, ni avec un exercice déjà en base sous une autre référence).
     *
     * @param  list<array{notion: Notion, exercices: list<array<string, mixed>>}>  $lots
     */
    private function verifierUnicite(array $lots): void
    {
        $exercices = collect($lots)->flatMap(fn (array $lot): array => $lot['exercices']);
        $erreurs = $exercices->pluck('ref')->duplicates()->unique()
            ->map(fn (string $ref): string => "Référence « {$ref} » présente dans plusieurs lots.")
            ->values()->all();

        $connues = [];

        foreach (Exercise::query()->whereNotIn('ref', $exercices->pluck('ref'))->get(['ref', 'type', 'payload']) as $existant) {
            $connues[self::empreinte($existant->type, $existant->payload)] = $existant->ref;
        }

        foreach ($exercices as $exercice) {
            $empreinte = self::empreinte($exercice['type'], $exercice['payload']);

            if (isset($connues[$empreinte])) {
                $erreurs[] = "{$exercice['ref']} : même contenu que {$connues[$empreinte]}.";
            }

            $connues[$empreinte] = $exercice['ref'];
        }

        if ($erreurs !== []) {
            throw ValidationException::withMessages($erreurs);
        }
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @param  array{crees: int, modifies: int, inchanges: int, conflits: list<string>, orphelins: list<string>, avertissements: list<string>}  $bilan
     */
    private function synchroniser(Notion $notion, array $donnees, bool $forcer, array &$bilan): void
    {
        $exercice = Exercise::query()->firstOrNew(['ref' => $donnees['ref']]);
        $existait = $exercice->exists;

        $exercice->fill([
            'notion_id' => $notion->id,
            'type' => $donnees['type'],
            'difficulte' => $donnees['difficulte'],
            'statut' => $donnees['statut'],
            'motif_rejet' => $donnees['motif_rejet'] ?? null,
            'payload' => $donnees['payload'],
            'solution' => $donnees['solution'],
            'explication' => $donnees['explication'] ?? null,
            'indice' => $donnees['indice'] ?? null,
        ]);

        foreach (['payload', 'solution'] as $colonne) {
            if ($existait && self::canonique($exercice->getOriginal($colonne)) === self::canonique($exercice->getAttribute($colonne))) {
                $exercice->setAttribute($colonne, $exercice->getOriginal($colonne));
            }
        }

        if ($existait && ! $exercice->isDirty()) {
            $bilan['inchanges']++;

            return;
        }

        if ($existait && ! $forcer && $exercice->modifieDepuisSynchronisation()) {
            $bilan['conflits'][] = $donnees['ref'];

            return;
        }

        if (! $existait) {
            $exercice->source = SourceExercice::Lot;
        }

        $maintenant = $exercice->freshTimestamp();
        $exercice->updated_at = $maintenant;
        $exercice->synchronise_le = $maintenant;
        $exercice->save();

        $existait ? $bilan['modifies']++ : $bilan['crees']++;
    }

    /**
     * Tableau aux clés triées récursivement : MySQL réordonne les clés des colonnes JSON.
     */
    private static function canonique(mixed $valeur): mixed
    {
        if (! is_array($valeur)) {
            return $valeur;
        }

        if (! array_is_list($valeur)) {
            ksort($valeur);
        }

        return array_map(self::canonique(...), $valeur);
    }

    /**
     * @param  array<string, mixed>  $donnees
     * @return list<string>
     */
    private function avertissements(array $donnees): array
    {
        $enonce = (new Exercise(['type' => $donnees['type'], 'payload' => $donnees['payload']]))->enonce();

        if (mb_strlen($enonce) > self::LONGUEUR_MAX_ENONCE) {
            return ["{$donnees['ref']} : énoncé de ".mb_strlen($enonce).' caractères (plus de '.self::LONGUEUR_MAX_ENONCE.').'];
        }

        return [];
    }
}
