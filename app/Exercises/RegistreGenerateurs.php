<?php

namespace App\Exercises;

use App\Exercises\Generators\AdditionSoustractionPosees;
use App\Exercises\Generators\AstucesCalculMental;
use App\Exercises\Generators\BullesComplements;
use App\Exercises\Generators\BullesDivisionsExactes;
use App\Exercises\Generators\BullesEcrituresDecimales;
use App\Exercises\Generators\BullesMultiples;
use App\Exercises\Generators\BullesSommesFractions;
use App\Exercises\Generators\BullesSuites;
use App\Exercises\Generators\Caisse;
use App\Exercises\Generators\CalculMentalNumeration;
use App\Exercises\Generators\CarreMagiqueAleatoire;
use App\Exercises\Generators\ComplementsQcm;
use App\Exercises\Generators\CompteEstBonAleatoire;
use App\Exercises\Generators\ConjugaisonFutur;
use App\Exercises\Generators\ConjugaisonImparfait;
use App\Exercises\Generators\ConjugaisonPasseCompose;
use App\Exercises\Generators\ConjugaisonPresent;
use App\Exercises\Generators\DivisionEuclidienne;
use App\Exercises\Generators\DoublesMoitiesVraiFaux;
use App\Exercises\Generators\EgalitesATrous;
use App\Exercises\Generators\EstimerParentheses;
use App\Exercises\Generators\ExerciceGenere;
use App\Exercises\Generators\FaitsNumeriques;
use App\Exercises\Generators\FunambuleDecimaux;
use App\Exercises\Generators\FunambuleFractions;
use App\Exercises\Generators\FunambuleGrandsNombres;
use App\Exercises\Generators\FunambuleNombres;
use App\Exercises\Generators\Generateur;
use App\Exercises\Generators\GenerateurReservoir;
use App\Exercises\Generators\HorlogeAiguilles;
use App\Exercises\Generators\MultiplicationPosee;
use App\Exercises\Generators\OrdreDeGrandeur;
use App\Exercises\Generators\PairesDecompositions;
use App\Exercises\Generators\PairesDoublesMoities;
use App\Exercises\Generators\PairesFractionsDecimales;
use App\Exercises\Generators\PairesTables;
use App\Exercises\Generators\PyramideAleatoire;
use App\Exercises\Generators\RangerDecimaux;
use App\Exercises\Generators\RangerEntiers;
use App\Exercises\Generators\RangerFractions;
use App\Exercises\Generators\TablesQcm;
use App\Exercises\Generators\TabletteFractions;
use App\Exercises\Generators\TabletteQuantite;
use App\Exercises\Generators\VerbesPremierGroupeParticuliers;
use App\Models\Exercise;
use App\Models\Notion;
use Illuminate\Database\Eloquent\Collection;
use LogicException;
use Random\Randomizer;

/**
 * Générateurs procéduraux, indexés par slug de notion. Leurs exercices sont validés d'office (réponses calculées,
 * ou tirées des réservoirs relus de `database/reservoirs`).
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
        BullesMultiples::class,
        Caisse::class,
        CarreMagiqueAleatoire::class,
        CompteEstBonAleatoire::class,
        HorlogeAiguilles::class,
        PairesDoublesMoities::class,
        PairesTables::class,
        PyramideAleatoire::class,
        TabletteFractions::class,
        TabletteQuantite::class,
        RangerEntiers::class,
        RangerDecimaux::class,
        RangerFractions::class,
        FunambuleNombres::class,
        FunambuleGrandsNombres::class,
        FunambuleFractions::class,
        FunambuleDecimaux::class,
        BullesEcrituresDecimales::class,
        BullesComplements::class,
        BullesDivisionsExactes::class,
        BullesSuites::class,
        BullesSommesFractions::class,
        PairesDecompositions::class,
        PairesFractionsDecimales::class,
        TablesQcm::class,
        OrdreDeGrandeur::class,
        ComplementsQcm::class,
        DoublesMoitiesVraiFaux::class,
    ];

    /**
     * Générateurs de chaque notion : une notion peut en avoir plusieurs (calcul, jeux, réservoir).
     *
     * @var array<string, list<Generateur>>
     */
    private array $instances = [];

    public function __construct(private RegistreTypes $types)
    {
        foreach (self::GENERATEURS as $classe) {
            $this->ajouter(new $classe);
        }

        foreach (GenerateurReservoir::charger(config('cm.reservoirs')) as $generateur) {
            $this->ajouter($generateur);
        }
    }

    private function ajouter(Generateur $generateur): void
    {
        $this->instances[$generateur->notion()][] = $generateur;
    }

    /**
     * Premier générateur de la notion (null si elle n'en a aucun).
     */
    public function pour(string $notion): ?Generateur
    {
        return $this->instances[$notion][0] ?? null;
    }

    /**
     * @return list<Generateur>
     */
    public function generateurs(string $notion): array
    {
        return $this->instances[$notion] ?? [];
    }

    /**
     * Le générateur de cette classe (les générateurs de calcul et de jeux n'existent qu'en un exemplaire).
     *
     * @param  class-string<Generateur>  $classe
     */
    public function parClasse(string $classe): ?Generateur
    {
        foreach ($this->instances as $generateurs) {
            foreach ($generateurs as $generateur) {
                if ($generateur instanceof $classe) {
                    return $generateur;
                }
            }
        }

        return null;
    }

    /**
     * Le réservoir relu d'une notion (null si elle n'en a pas).
     */
    public function reservoir(string $notion): ?GenerateurReservoir
    {
        foreach ($this->generateurs($notion) as $generateur) {
            if ($generateur instanceof GenerateurReservoir) {
                return $generateur;
            }
        }

        return null;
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
        $generateurs = $this->generateurs($notion) ?: throw new LogicException("Aucun générateur pour la notion {$notion}.");
        $hasard ??= new Randomizer;
        $tirages = [];
        // Les générateurs de la notion passent à tour de rôle, en partant d'un rang tiré au hasard : la séance mélange les jeux.
        $depart = $hasard->getInt(0, count($generateurs) - 1);

        for ($essai = 0; count($tirages) < $nombre && $essai < $nombre * 20; $essai++) {
            $generateur = $generateurs[($depart + $essai) % count($generateurs)];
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
            ->map(fn (ExerciceGenere $genere): Exercise => $this->enregistrer($genere, $notion));
    }

    /**
     * Tire et enregistre des exercices tous différents parmi des générateurs choisis (les manches d'un jeu),
     * à la difficulté donnée : chaque exercice va dans la notion de son générateur.
     *
     * @param  list<Generateur>  $generateurs
     * @return Collection<int, Exercise>
     *
     * @throws LogicException si un générateur produit un exercice invalide.
     */
    public function genererAvec(array $generateurs, int $nombre, int $difficulte, ?Randomizer $hasard = null): Collection
    {
        if ($generateurs === []) {
            return new Collection;
        }

        $hasard ??= new Randomizer;
        $notions = Notion::query()->whereIn('slug', array_map(fn (Generateur $generateur): string => $generateur->notion(), $generateurs))->get()->keyBy('slug');
        $exercices = [];

        for ($essai = 0; count($exercices) < $nombre && $essai < $nombre * 20; $essai++) {
            $generateur = $generateurs[$hasard->getInt(0, count($generateurs) - 1)];
            $notion = $notions->get($generateur->notion());
            $genere = $generateur->generer($difficulte, $hasard);
            $ref = $genere->ref($generateur->notion());

            if ($notion === null || isset($exercices[$ref])) {
                continue;
            }

            $erreurs = $this->types->valider($genere->type, $genere->payload, $genere->solution);

            if ($erreurs !== []) {
                throw new LogicException("Exercice généré invalide ({$generateur->notion()}) : ".implode(' ', $erreurs));
            }

            $exercices[$ref] = $this->enregistrer($genere, $notion);
        }

        return new Collection(array_values($exercices));
    }

    /**
     * Enregistre un tirage, validé d'office ; un tirage déjà en base est réutilisé.
     */
    private function enregistrer(ExerciceGenere $genere, Notion $notion): Exercise
    {
        return Exercise::query()->firstOrCreate(
            ['ref' => $genere->ref($notion->slug)],
            [
                ...$genere->attributs(),
                'notion_id' => $notion->id,
                'statut' => StatutExercice::Valide,
                'source' => SourceExercice::Generateur,
            ],
        );
    }
}
