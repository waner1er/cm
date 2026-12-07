<?php

namespace App\Support;

use App\Models\Child;
use Illuminate\Http\Request;

/**
 * Univers choisi par l'enfant : il décide de toute l'esthétique de l'espace enfant (attribut `data-univers`,
 * voir resources/css/theme.css) et du vocabulaire (lang/fr/univers.php : une séance = une expédition…).
 * Rangé dans `children.theme_slug` ; Explorateurs tant que l'enfant n'a pas choisi.
 */
enum Univers: string
{
    case Explorateurs = 'explorateurs';
    case Enqueteurs = 'enqueteurs';
    case Station = 'station';
    case Inventeurs = 'inventeurs';

    public static function defaut(): self
    {
        return self::Explorateurs;
    }

    public static function pour(?Child $enfant): self
    {
        return self::tryFrom((string) $enfant?->theme_slug) ?? self::defaut();
    }

    /**
     * Univers de l'enfant connecté sur cet appareil (celui du middleware s'il est passé par là).
     */
    public static function courant(Request $request): self
    {
        $enfant = $request->attributes->get('enfant') ?? SessionEnfant::enfant($request);

        return self::pour($enfant instanceof Child ? $enfant : null);
    }

    /**
     * Fichier de la police du texte courant, préchargé par le gabarit.
     */
    public function policeTexte(): string
    {
        return match ($this) {
            self::Explorateurs => 'andika-latin-400-normal.woff2',
            self::Enqueteurs => 'lexend-latin-400-normal.woff2',
            self::Station => 'atkinson-hyperlegible-latin-400-normal.woff2',
            self::Inventeurs => 'fira-sans-latin-400-normal.woff2',
        };
    }

    public function nom(): string
    {
        return $this->mot('nom');
    }

    /**
     * Couleurs de l'aperçu sur l'écran de choix (fond, accent, encre) : celles de resources/css/theme.css.
     *
     * @return array{fond: string, accent: string, encre: string}
     */
    public function apercu(): array
    {
        return match ($this) {
            self::Explorateurs => ['fond' => '#F4ECDD', 'accent' => '#1E5A46', 'encre' => '#1F2A28'],
            self::Enqueteurs => ['fond' => '#FFE800', 'accent' => '#914E72', 'encre' => '#1D1B24'],
            self::Station => ['fond' => '#2A2E35', 'accent' => '#4CC7CF', 'encre' => '#ECE5D3'],
            self::Inventeurs => ['fond' => '#1C3F7A', 'accent' => '#F2F5F8', 'encre' => '#F2F5F8'],
        };
    }

    /**
     * Mot du vocabulaire de l'univers : seance, seances, seance_du_jour, notion, notions, depart, quitter…
     */
    public function mot(string $cle): string
    {
        return __("univers.{$this->value}.{$cle}");
    }
}
