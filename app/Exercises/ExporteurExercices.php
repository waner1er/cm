<?php

namespace App\Exercises;

use App\Models\Exercise;
use App\Models\Notion;
use App\Models\Subject;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Réécrit les lots JSON depuis la base, après une relecture dans l'admin.
 * Les fichiers restent la source versionnée : `exercices:importer` les recharge en production.
 */
class ExporteurExercices
{
    /**
     * Ordre de lecture des clés de payload et solution (MySQL range les clés JSON à sa façon).
     *
     * @var list<string>
     */
    public const ORDRE_CLES = ['consigne', 'question', 'affirmation', 'texte', 'unite', 'choix', 'index', 'valeur', 'reponses', 'trous', 'ignorer_accents'];

    /**
     * @param  list<string>  $matieres  Slugs de matière (toutes si vide).
     * @return array{ecrits: list<string>, supprimes: list<string>}
     */
    public function exporter(string $dossier, array $matieres = []): array
    {
        $bilan = ['ecrits' => [], 'supprimes' => []];

        $subjects = Subject::query()
            ->when($matieres !== [], fn ($query) => $query->whereIn('slug', $matieres))
            ->with(['domains.notions.exercises' => fn ($query) => $query->rediges()])
            ->get();

        foreach ($subjects as $subject) {
            foreach ($subject->domains->flatMap->notions as $notion) {
                $fichier = "{$dossier}/{$subject->slug}/{$notion->slug}.json";

                if ($notion->exercises->isEmpty()) {
                    if (File::exists($fichier)) {
                        File::delete($fichier);
                        $bilan['supprimes'][] = $fichier;
                    }

                    continue;
                }

                File::ensureDirectoryExists(dirname($fichier));
                File::put($fichier, $this->contenu($notion));
                $bilan['ecrits'][] = $fichier;

                DB::table('exercises')
                    ->whereIn('id', $notion->exercises->modelKeys())
                    ->update(['synchronise_le' => DB::raw('updated_at')]);
            }
        }

        return $bilan;
    }

    private function contenu(Notion $notion): string
    {
        $exercices = $notion->exercises
            ->sortBy('ref', SORT_NATURAL)
            ->map(fn (Exercise $exercice): array => array_filter([
                'ref' => $exercice->ref,
                'type' => $exercice->type,
                'difficulte' => $exercice->difficulte,
                'statut' => $exercice->statut->value,
                'motif_rejet' => $exercice->motif_rejet,
                'payload' => $this->ordonner($exercice->payload),
                'solution' => $this->ordonner($exercice->solution),
                'explication' => $exercice->explication,
                'indice' => $exercice->indice,
            ], fn (mixed $valeur): bool => $valeur !== null))
            ->values()
            ->all();

        return json_encode(['exercices' => $exercices], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
    }

    /**
     * @param  array<string, mixed>  $valeurs
     * @return array<string, mixed>
     */
    private function ordonner(array $valeurs): array
    {
        uksort($valeurs, function (string $a, string $b): int {
            $rangA = array_search($a, self::ORDRE_CLES, true);
            $rangB = array_search($b, self::ORDRE_CLES, true);

            return ($rangA === false ? PHP_INT_MAX : $rangA) <=> ($rangB === false ? PHP_INT_MAX : $rangB) ?: strcmp($a, $b);
        });

        return $valeurs;
    }
}
