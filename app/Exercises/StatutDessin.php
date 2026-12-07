<?php

namespace App\Exercises;

/**
 * Cycle de vie d'un dessin libre : envoyé par l'enfant, puis corrigé par le parent
 * (c'est seulement alors qu'il compte dans la progression).
 */
enum StatutDessin: string
{
    case EnAttente = 'en_attente';
    case Corrige = 'corrige';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'À corriger',
            self::Corrige => 'Corrigé',
        };
    }
}
