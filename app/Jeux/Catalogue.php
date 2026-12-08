<?php

namespace App\Jeux;

use App\Exercises\Generators\AstucesCalculMental;
use App\Exercises\Generators\BullesMultiples;
use App\Exercises\Generators\Caisse;
use App\Exercises\Generators\CarreMagiqueAleatoire;
use App\Exercises\Generators\CompteEstBonAleatoire;
use App\Exercises\Generators\ConjugaisonFutur;
use App\Exercises\Generators\ConjugaisonImparfait;
use App\Exercises\Generators\ConjugaisonPresent;
use App\Exercises\Generators\FaitsNumeriques;
use App\Exercises\Generators\Generateur;
use App\Exercises\Generators\HorlogeAiguilles;
use App\Exercises\Generators\PairesDoublesMoities;
use App\Exercises\Generators\PairesTables;
use App\Exercises\Generators\PyramideAleatoire;
use App\Exercises\Generators\TabletteFractions;
use App\Exercises\Generators\TabletteQuantite;
use App\Exercises\RegistreGenerateurs;
use App\Models\Exercise;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Random\Randomizer;

/**
 * Catalogue des jeux (esprit Calcul@TICE : une compétence, une mécanique, des manches, des niveaux, un chrono).
 * Les jeux sont écrits ici, en PHP ; un jeu dont aucune source n'a de quoi tirer des manches n'est pas proposé.
 */
class Catalogue
{
    public const NIVEAUX = 3;

    private const MEMORY = [120, 100, 80];

    private const BULLES = [45, 35, 25];

    private const VRAI_FAUX = [15, 12, 8];

    /**
     * @var list<Jeu>|null
     */
    private ?array $jouables = null;

    public function __construct(private RegistreGenerateurs $registre) {}

    /**
     * @return list<Jeu>
     */
    public static function definitions(): array
    {
        return [
            // Mathématiques
            new Jeu('calcul-eclair', 'Calcul éclair', 'Tables, doubles, compléments : écris le résultat avant la fin du chrono.', 'mathematiques',
                chrono: [20, 12, 8], generateurs: [FaitsNumeriques::class]),
            new Jeu('calcul-malin', 'Calcul malin', 'Calcule de tête en trouvant le chemin le plus court.', 'mathematiques',
                chrono: [40, 30, 20], generateurs: [AstucesCalculMental::class]),
            new Jeu('attrape-multiples', 'Attrape les multiples', 'Touche toutes les bulles qui sont des multiples, et seulement elles.', 'mathematiques',
                manches: 8, chrono: self::BULLES, generateurs: [BullesMultiples::class]),
            new Jeu('memory-tables', 'Memory des tables', 'Retourne les cartes et retrouve chaque calcul avec son résultat.', 'mathematiques',
                manches: 5, chrono: self::MEMORY, generateurs: [PairesTables::class]),
            new Jeu('doubles-moities', 'Doubles et moitiés', 'Retrouve les paires : un nombre et son double, ou sa moitié.', 'mathematiques',
                manches: 5, chrono: self::MEMORY, generateurs: [PairesDoublesMoities::class]),
            new Jeu('caisse', 'La caisse', 'Paie le prix juste ou rends la monnaie avec les pièces et les billets.', 'mathematiques',
                manches: 8, chrono: [null, 60, 40], generateurs: [Caisse::class]),
            new Jeu('horloger', 'L’horloger', 'Lis l’heure, règle les aiguilles, calcule l’heure d’arrivée.', 'mathematiques',
                manches: 8, chrono: [null, 45, 30], generateurs: [HorlogeAiguilles::class]),
            new Jeu('tablette', 'La tablette de chocolat', 'Croque la bonne part de la tablette.', 'mathematiques',
                manches: 8, chrono: [null, 45, 30], generateurs: [TabletteFractions::class, TabletteQuantite::class]),
            new Jeu('pyramide', 'La pyramide', 'Chaque brique est la somme des deux briques du dessous : complète la pyramide.', 'mathematiques',
                manches: 6, generateurs: [PyramideAleatoire::class]),
            new Jeu('carre-magique', 'Le carré magique', 'Remplis la grille : chaque ligne, colonne et diagonale a la même somme.', 'mathematiques',
                manches: 5, generateurs: [CarreMagiqueAleatoire::class]),
            new Jeu('compte-est-bon', 'Le compte est bon', 'Combine les nombres pour atteindre la cible.', 'mathematiques',
                manches: 5, generateurs: [CompteEstBonAleatoire::class]),
            new Jeu('memory-mesures', 'Memory des mesures', 'Retrouve les mesures égales : longueurs, masses, contenances.', 'mathematiques',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['maths-longueurs', 'maths-masses', 'maths-contenances']),
            new Jeu('geometrie-vrai-faux', 'Vrai ou faux des figures', 'Angles, triangles, solides : vrai ou faux, vite !', 'mathematiques',
                chrono: self::VRAI_FAUX, section: 'vrai_faux', notions: ['maths-angles', 'maths-solides', 'maths-triangles-quadrilateres']),

            // Français
            new Jeu('attrape-mots', 'Attrape-mots', 'Touche tous les mots demandés : noms, verbes, déterminants, pronoms…', 'francais',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['fr-nature-et-fonction', 'fr-determinants', 'fr-pronoms-personnels', 'fr-mots-generiques', 'fr-familles-de-mots', 'fr-accords-groupe-nominal', 'fr-types-de-phrases']),
            new Jeu('chasse-aux-temps', 'La chasse aux temps', 'Touche les verbes conjugués au temps demandé.', 'francais',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['fr-imparfait', 'fr-futur', 'fr-passe-compose']),
            new Jeu('conjugaison-eclair', 'Conjugaison éclair', 'Conjugue le verbe à toutes les personnes avant la fin du chrono.', 'francais',
                manches: 6, chrono: [90, 70, 50], generateurs: [ConjugaisonPresent::class, ConjugaisonImparfait::class, ConjugaisonFutur::class]),
            new Jeu('lettres-en-vrac', 'Lettres en vrac', 'Remets les lettres dans l’ordre pour écrire le mot.', 'francais',
                chrono: [null, 60, 40], section: 'lettres', notions: ['fr-orthographe-des-mots']),
            new Jeu('memory-des-mots', 'Memory des mots', 'Synonymes, contraires, expressions : retrouve les paires.', 'francais',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['fr-synonymes-antonymes', 'fr-expressions', 'fr-mots-generiques', 'fr-heroines-heros']),

            // Anglais
            new Jeu('memory-anglais', 'English memory', 'Retrouve chaque mot anglais avec sa traduction.', 'anglais',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['en-*']),
            new Jeu('spelling', 'Spelling', 'Remets les lettres dans l’ordre pour écrire le mot anglais.', 'anglais',
                chrono: [null, 60, 40], section: 'lettres', notions: ['en-*']),
            new Jeu('catch-the-words', 'Catch the words', 'Touche les mots anglais demandés.', 'anglais',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['en-*']),

            // Histoire-géographie
            new Jeu('memory-histoire', 'Memory de l’histoire', 'Retrouve chaque date, personnage ou mot avec ce qui va avec.', 'histoire-geographie',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['hg-1789-annee-revolutionnaire', 'hg-louis-14-versailles', 'hg-grandes-explorations', 'hg-societe-trois-ordres', 'hg-vivre-au-moyen-age']),
            new Jeu('memory-du-monde', 'Memory du monde', 'Continents, océans, transports, cuisines : retrouve les paires.', 'histoire-geographie',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['hg-aires-regionales-planisphere', 'hg-se-deplacer', 'hg-se-nourrir-dans-le-monde']),
            new Jeu('histoire-vrai-faux', 'Vrai ou faux de l’histoire', 'Une affirmation : vrai ou faux ? Réponds vite !', 'histoire-geographie',
                chrono: self::VRAI_FAUX, section: 'vrai_faux', notions: ['hg-*']),
            new Jeu('attrape-indices', 'Attrape-indices', 'Touche les mots qui vont avec la consigne.', 'histoire-geographie',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['hg-*']),

            // Sciences et technologie
            new Jeu('hamster-programmeur', 'Le hamster programmeur', 'Assemble les blocs pour guider le hamster jusqu’aux graines.', 'sciences-technologie',
                manches: 6, notions: ['sciences-programmation', 'maths-reperage-deplacements'], type: 'programmation'),
            new Jeu('tri-express', 'Tri express', 'Vivant ou non, mélange ou corps pur, transparent ou opaque : trie vite !', 'sciences-technologie',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['sciences-*']),
            new Jeu('memory-sciences', 'Memory des sciences', 'Retrouve chaque mot avec sa définition ou son exemple.', 'sciences-technologie',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['sciences-*']),
            new Jeu('sciences-vrai-faux', 'Vrai ou faux des sciences', 'Une affirmation : vrai ou faux ? Réponds vite !', 'sciences-technologie',
                chrono: self::VRAI_FAUX, section: 'vrai_faux', notions: ['sciences-*']),

            // EMC
            new Jeu('emc-vrai-faux', 'Vrai ou faux du citoyen', 'Règles, droits, numérique : vrai ou faux ? Réponds vite !', 'emc',
                chrono: self::VRAI_FAUX, section: 'vrai_faux', notions: ['emc-*']),
            new Jeu('bons-gestes', 'Les bons gestes', 'Touche les bons gestes et les bonnes attitudes.', 'emc',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['emc-*']),
            new Jeu('memory-citoyen', 'Memory du citoyen', 'Symboles, numéros d’urgence, mots de la démocratie : retrouve les paires.', 'emc',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['emc-*']),

            // Arts
            new Jeu('memory-arts', 'Memory des arts', 'Œuvres, artistes, instruments : retrouve les paires.', 'arts',
                manches: 5, chrono: self::MEMORY, section: 'paires', notions: ['arts-*']),
            new Jeu('attrape-couleurs', 'Attrape-couleurs et instruments', 'Touche les couleurs, les matières ou les instruments demandés.', 'arts',
                manches: 8, chrono: self::BULLES, section: 'bulles', notions: ['arts-*']),
            new Jeu('lettres-instruments', 'Instruments en vrac', 'Remets les lettres dans l’ordre pour écrire l’instrument.', 'arts',
                chrono: [null, 60, 40], section: 'lettres', notions: ['arts-*']),
        ];
    }

    /**
     * Les jeux qui ont de quoi tirer des manches.
     *
     * @return list<Jeu>
     */
    public function tous(): array
    {
        return $this->jouables ??= array_values(array_filter(self::definitions(), fn (Jeu $jeu): bool => $this->estJouable($jeu)));
    }

    public function trouver(string $slug): ?Jeu
    {
        return array_find($this->tous(), fn (Jeu $jeu): bool => $jeu->slug === $slug);
    }

    /**
     * @return list<Jeu>
     */
    public function pourMatiere(string $matiere): array
    {
        return array_values(array_filter($this->tous(), fn (Jeu $jeu): bool => $jeu->matiere === $matiere));
    }

    /**
     * Ids des exercices d'une partie : autant que de manches (moins si la source s'épuise), tous différents.
     *
     * @return Collection<int, int>
     */
    public function tirer(Jeu $jeu, int $niveau, ?Randomizer $hasard = null): Collection
    {
        if ($jeu->type !== null) {
            return $this->exercicesRediges($jeu)
                ->orderByRaw('case when difficulte >= ? then difficulte - ? else ? - difficulte end', [$niveau, $niveau, $niveau])
                ->inRandomOrder()
                ->limit($jeu->manches)
                ->pluck('id')
                ->shuffle()
                ->values();
        }

        return collect($this->registre->genererAvec($this->sources($jeu), $jeu->manches, $niveau, $hasard)->modelKeys());
    }

    /**
     * Générateurs d'un jeu : ses classes, ou les réservoirs de ses notions réduits à sa section.
     *
     * @return list<Generateur>
     */
    public function sources(Jeu $jeu): array
    {
        if ($jeu->section === null) {
            return array_values(array_filter(array_map($this->registre->parClasse(...), $jeu->generateurs)));
        }

        $notions = array_filter($this->registre->notions(), fn (string $notion): bool => Str::is($jeu->notions, $notion));

        return array_values(array_filter(array_map(
            fn (string $notion) => $this->registre->reservoir($notion)?->seulement($jeu->section),
            $notions,
        )));
    }

    private function estJouable(Jeu $jeu): bool
    {
        return $jeu->type !== null ? $this->exercicesRediges($jeu)->exists() : $this->sources($jeu) !== [];
    }

    /**
     * @return Builder<Exercise>
     */
    private function exercicesRediges(Jeu $jeu): Builder
    {
        return Exercise::query()->valides()->rediges()
            ->where('type', $jeu->type)
            ->whereHas('notion', fn ($notions) => $notions->whereIn('slug', $jeu->notions));
    }
}
