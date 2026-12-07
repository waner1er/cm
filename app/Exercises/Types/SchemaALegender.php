<?php

namespace App\Exercises\Types;

/**
 * Schéma à légender : toucher la partie demandée, ou poser chaque étiquette au bout de son trait de rappel.
 * Schémas dessinés à la main dans resources/svg/schemas (plante, circuit-electrique, appareil-digestif,
 * cycle-de-l-eau, squelette).
 *
 * Voir {@see ZonesSvg} pour le format (clé `schema` au lieu de `carte`).
 */
class SchemaALegender extends ZonesSvg
{
    public static function slug(): string
    {
        return 'schema_a_legender';
    }

    public static function libelle(): string
    {
        return 'Schéma à légender';
    }

    public static function dossier(): string
    {
        return 'schemas';
    }

    public static function cle(): string
    {
        return 'schema';
    }
}
