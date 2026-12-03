<?php

namespace App\Models;

use Database\Factories\ChildFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Hash;

/**
 * Profil enfant. Pas d'email ni de nom de famille : prénom, avatar et PIN à 4 chiffres.
 */
#[Fillable(['prenom', 'avatar', 'theme_slug', 'pin_hash', 'niveau'])]
#[Hidden(['pin_hash'])]
class Child extends Model
{
    /** @use HasFactory<ChildFactory> */
    use HasFactory;

    /**
     * Couleurs proposées pour l'avatar placeholder (initiale sur fond coloré).
     *
     * @var array<string, string>
     */
    public const AVATARS = [
        'rouge' => 'Rouge',
        'orange' => 'Orange',
        'jaune' => 'Jaune',
        'vert' => 'Vert',
        'bleu' => 'Bleu',
        'violet' => 'Violet',
        'rose' => 'Rose',
        'gris' => 'Gris',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pin_hash' => 'hashed',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<PracticeSession, $this>
     */
    public function practiceSessions(): HasMany
    {
        return $this->hasMany(PracticeSession::class);
    }

    public function verifierPin(string $pin): bool
    {
        return Hash::check($pin, $this->pin_hash);
    }

    public function initiale(): string
    {
        return mb_strtoupper(mb_substr($this->prenom, 0, 1));
    }

    /**
     * Classe Tailwind du fond de l'avatar placeholder.
     */
    public function couleurAvatar(): string
    {
        return match ($this->avatar) {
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
