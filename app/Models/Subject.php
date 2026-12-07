<?php

namespace App\Models;

use Database\Factories\SubjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Matière du programme (français, mathématiques…). Alimentée par `programme:importer`.
 */
#[Fillable(['slug', 'nom', 'couleur', 'icone', 'reference_bo', 'ordre'])]
class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory;

    /**
     * Couleurs autorisées dans les YAML du programme.
     *
     * @var list<string>
     */
    public const COULEURS = ['rouge', 'orange', 'jaune', 'vert', 'bleu', 'violet', 'rose', 'gris'];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<Domain, $this>
     */
    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class)->orderBy('ordre');
    }

    /**
     * @return HasManyThrough<Notion, Domain, $this>
     */
    public function notions(): HasManyThrough
    {
        return $this->hasManyThrough(Notion::class, Domain::class);
    }

    /**
     * Classe Tailwind du fond de l'onglet de la matière.
     */
    /**
     * Code de la couleur dans le thème de l'espace enfant (attribut `data-matiere`), déduit de la couleur du programme.
     */
    public static function codeTheme(?string $couleur): ?string
    {
        return match ($couleur) {
            'rouge' => 'fr',
            'bleu' => 'ma',
            'violet' => 'an',
            'orange' => 'hg',
            'vert' => 'sc',
            'jaune' => 'emc',
            'rose' => 'ar',
            default => null,
        };
    }

    public function code(): ?string
    {
        return self::codeTheme($this->couleur);
    }

    /**
     * Abréviation affichée dans l'avatar de la matière (« Fr », « Ma », « HG »…).
     */
    public function abreviation(): string
    {
        return match ($this->slug) {
            'francais' => 'Fr',
            'mathematiques' => 'Ma',
            'anglais' => 'An',
            'histoire-geographie' => 'HG',
            'sciences-technologie' => 'Sc',
            'emc' => 'EMC',
            'arts' => 'Ar',
            default => mb_convert_case(mb_substr($this->nom, 0, 2), MB_CASE_TITLE),
        };
    }

    /**
     * Nom court pour les étiquettes de l'espace enfant (tuiles de matières), où le nom complet déborde.
     */
    public function nomCourt(): string
    {
        return match ($this->slug) {
            'mathematiques' => 'Maths',
            'histoire-geographie' => 'Histoire-géo',
            'sciences-technologie' => 'Sciences',
            default => $this->nom,
        };
    }

    public function classeCouleur(): string
    {
        return match ($this->couleur) {
            'rouge' => 'bg-red-500',
            'orange' => 'bg-orange-500',
            'jaune' => 'bg-yellow-400',
            'vert' => 'bg-green-600',
            'bleu' => 'bg-blue-600',
            'violet' => 'bg-violet-600',
            'rose' => 'bg-pink-500',
            default => 'bg-slate-500',
        };
    }
}
