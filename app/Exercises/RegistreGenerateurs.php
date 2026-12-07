<?php

namespace App\Exercises;

use App\Exercises\Generators\AdditionSoustractionPosees;
use App\Exercises\Generators\AstucesCalculMental;
use App\Exercises\Generators\CalculMentalNumeration;
use App\Exercises\Generators\ConjugaisonFutur;
use App\Exercises\Generators\ConjugaisonImparfait;
use App\Exercises\Generators\ConjugaisonPasseCompose;
use App\Exercises\Generators\ConjugaisonPresent;
use App\Exercises\Generators\DivisionEuclidienne;
use App\Exercises\Generators\EgalitesATrous;
use App\Exercises\Generators\EstimerParentheses;
use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\Generators\FaitsNumeriques;
use App\Exercises\Generators\Generateur;
use App\Exercises\Generators\MultiplicationPosee;
use App\Exercises\Generators\VerbesPremierGroupeParticuliers;
use App\Models\Exercise;
use App\Models\Notion;
use Illuminate\Database\Eloquent\Collection;
use LogicException;
use Random\Randomizer;

/**
 * Générateurs procéduraux, indexés par slug de notion. Leurs exercices sont validés d'office (réponses calculées).
 */
class RegistreGenerateurs
{
    /**
     * @var list<class-string<Generateur>>
     */
    public const GENERATEURS = [
        FaitsNumeriques::class,
        CalculMentalNumeration::class,
        AstucesCalculMental::class,
        EstimerParentheses::class,
        AdditionSoustractionPosees::class,
        MultiplicationPosee::class,
        DivisionEuclidienne::class,
        EgalitesATrous::class,
        ConjugaisonPresent::class,
        ConjugaisonImparfait::class,
        ConjugaisonFutur::class,
        ConjugaisonPasseCompose::class,
        VerbesPremierGroupeParticuliers::class,
    ];

    /**
     * @var array<string, Generateur>
     */
    private array $instances = [];

    public function __construct(private RegistreTypes $types)
    {
        foreach (self::GENERATEURS as $classe) {
            $this->instances[$classe::notion()] = new $classe;
        }
    }

    public function pour(string $notion): ?Generateur
    {
        return $this->instances[$notion] ?? null;
    }

    /**
     * @return list<string> Slugs des notions qui ont un générateur.
     */
    public function notions(): array
    {
        return array_keys($this->instances);
    }

    /**
     * Tire des exercices tous différents, validés par le schéma de leur type.
     * Sans difficulté imposée, elle monte de 1 à 3 au fil de la liste.
     *
     * @return list<ExerciceGenere>
     *
     * @throws LogicException si un générateur produit un exercice invalide.
     */
    public function tirer(string $notion, int $nombre, ?Randomizer $hasard = null, ?int $difficulte = null): array
    {
        $generateur = $this->pour($notion) ?? throw new LogicException("Aucun générateur pour la notion {$notion}.");
        $hasard ??= new Randomizer;
        $tirages = [];

        for ($essai = 0; count($tirages) < $nombre && $essai < $nombre * 20; $essai++) {
            $genere = $generateur->generer($difficulte ?? 1 + intdiv(count($tirages) * 3, $nombre), $hasard);
            $ref = $genere->ref($notion);

            if (isset($tirages[$ref])) {
                continue;
            }

            $erreurs = $this->types->valider($genere->type, $genere->payload, $genere->solution);

            if ($erreurs !== []) {
                throw new LogicException("Exercice généré invalide ({$notion}) : ".implode(' ', $erreurs));
            }

            $tirages[$ref] = $genere;
        }

        return array_values($tirages);
    }

    /**
     * Tire et enregistre des exercices pour une notion ; un tirage déjà en base est réutilisé.
     *
     * @return Collection<int, Exercise>
     */
    public function generer(Notion $notion, int $nombre, ?Randomizer $hasard = null, ?int $difficulte = null): Collection
    {
        return Collection::make($this->tirer($notion->slug, $nombre, $hasard, $difficulte))
            ->map(fn (ExerciceGenere $genere): Exercise => Exercise::query()->firstOrCreate(
                ['ref' => $genere->ref($notion->slug)],
                [
                    ...$genere->attributs(),
                    'notion_id' => $notion->id,
                    'statut' => StatutExercice::Valide,
                    'source' => SourceExercice::Generateur,
                ],
            ));
    }
}
