<?php

namespace App\Progression;

/**
 * Palier de maîtrise d'une notion (§8.1 du plan), déduit du score de 0 à 100.
 */
enum Palier: string
{
    case Decouverte = 'decouverte';
    case EnCours = 'en_cours';
    case Acquis = 'acquis';
    case Maitrise = 'maitrise';

    /**
     * Score à partir duquel une notion est acquise.
     */
    public const SEUIL_ACQUIS = 70;

    public static function depuisScore(int $score): self
    {
        foreach (self::cases() as $palier) {
            [$minimum, $maximum] = $palier->bornes();

            if ($score >= $minimum && $score <= $maximum) {
                return $palier;
            }
        }

        return $score < 0 ? self::Decouverte : self::Maitrise;
    }

    /**
     * Scores minimal et maximal du palier.
     *
     * @return array{0: int, 1: int}
     */
    public function bornes(): array
    {
        return match ($this) {
            self::Decouverte => [0, 39],
            self::EnCours => [40, self::SEUIL_ACQUIS - 1],
            self::Acquis => [self::SEUIL_ACQUIS, 89],
            self::Maitrise => [90, 100],
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Decouverte => 'Découverte',
            self::EnCours => 'En cours',
            self::Acquis => 'Acquis',
            self::Maitrise => 'Maîtrisé',
        };
    }

    /**
     * Difficulté des exercices proposés : 1 pour découvrir, 3 pour viser la maîtrise.
     */
    public function difficulte(): int
    {
        return match ($this) {
            self::Decouverte => 1,
            self::EnCours => 2,
            self::Acquis, self::Maitrise => 3,
        };
    }

    public function rang(): int
    {
        return match ($this) {
            self::Decouverte => 1,
            self::EnCours => 2,
            self::Acquis => 3,
            self::Maitrise => 4,
        };
    }

    public function estAcquis(): bool
    {
        return $this->rang() >= self::Acquis->rang();
    }

    /**
     * Classes Tailwind de la pastille du palier.
     */
    public function classeCouleur(): string
    {
        return match ($this) {
            self::Decouverte => 'bg-orange-100 text-orange-800',
            self::EnCours => 'bg-yellow-100 text-yellow-800',
            self::Acquis => 'bg-lime-100 text-lime-800',
            self::Maitrise => 'bg-green-600 text-white',
        };
    }

    /**
     * Couleur Filament (espace parent).
     */
    public function couleurFilament(): string
    {
        return match ($this) {
            self::Decouverte => 'danger',
            self::EnCours => 'warning',
            self::Acquis => 'info',
            self::Maitrise => 'success',
        };
    }
}
