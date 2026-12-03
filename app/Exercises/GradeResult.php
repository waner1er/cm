<?php

namespace App\Exercises;

/**
 * Résultat de la correction d'une réponse.
 */
final readonly class GradeResult
{
    /**
     * @param  bool|null  $correct  null quand la correction revient au parent (dessin libre).
     * @param  float  $score  Entre 0 et 1, partiel possible.
     * @param  string|null  $feedback  Message montré à l'enfant après sa réponse.
     */
    public function __construct(
        public ?bool $correct,
        public float $score,
        public ?string $feedback = null,
        public bool $needsReview = false,
    ) {}

    public static function juste(?string $feedback = null): self
    {
        return new self(true, 1.0, $feedback);
    }

    public static function faux(?string $feedback = null): self
    {
        return new self(false, 0.0, $feedback);
    }

    public static function partiel(float $score, ?string $feedback = null): self
    {
        $score = max(0.0, min(1.0, $score));

        return new self($score >= 1.0, $score, $feedback);
    }
}
