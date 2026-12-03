<?php

namespace App\Exercises;

/**
 * Cycle de vie d'un exercice : seuls les exercices validés sont proposés aux enfants.
 */
enum StatutExercice: string
{
    case Brouillon = 'brouillon';
    case Valide = 'valide';
    case Rejete = 'rejete';

    public function libelle(): string
    {
        return match ($this) {
            self::Brouillon => 'Brouillon',
            self::Valide => 'Validé',
            self::Rejete => 'Rejeté',
        };
    }
}
