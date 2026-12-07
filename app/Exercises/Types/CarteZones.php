<?php

namespace App\Exercises\Types;

/**
 * Carte à zones : toucher un continent, un océan, une région… ou poser des étiquettes sur la carte.
 * Fonds dans resources/svg/maps (monde-continents, monde-oceans, monde-regions, france-regions).
 *
 * Voir {@see ZonesSvg} pour le format.
 */
class CarteZones extends ZonesSvg
{
    public static function slug(): string
    {
        return 'carte_zones';
    }

    public static function libelle(): string
    {
        return 'Carte à zones';
    }

    public static function dossier(): string
    {
        return 'maps';
    }

    public static function cle(): string
    {
        return 'carte';
    }
}
