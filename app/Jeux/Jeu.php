<?php

namespace App\Jeux;

use App\Exercises\Generators\Generateur;

/**
 * Un jeu du catalogue : une seule compétence, une seule mécanique, une partie courte en manches, trois niveaux
 * (la difficulté des manches), et parfois un chrono par manche. Ses manches viennent :
 * - de générateurs (`generateurs`) ;
 * - ou d'une section des réservoirs relus (`section` + `notions`) ;
 * - ou des exercices rédigés et validés d'un type (`type` + `notions`).
 * `scene` impose sa scène animée aux manches qui s'y prêtent (voir `Scenes`).
 */
final readonly class Jeu
{
    /**
     * @param  string  $matiere  Slug de la matière.
     * @param  list<int|null>  $chrono  Secondes par manche aux niveaux 1, 2 et 3 (null : sans chrono).
     * @param  list<class-string<Generateur>>  $generateurs
     * @param  list<string>  $notions  Slugs des notions (réservoirs ou exercices rédigés).
     */
    public function __construct(
        public string $slug,
        public string $titre,
        public string $consigne,
        public string $matiere,
        public int $manches = 10,
        public array $chrono = [null, null, null],
        public array $generateurs = [],
        public ?string $section = null,
        public array $notions = [],
        public ?string $type = null,
        public ?string $scene = null,
    ) {}

    public function chrono(int $niveau): ?int
    {
        return $this->chrono[$niveau - 1] ?? null;
    }

    public function aUnChrono(): bool
    {
        return array_filter($this->chrono) !== [];
    }
}
