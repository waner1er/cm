<?php

namespace App\Models;

use App\Progression\Palier;
use Database\Factories\NotionMasteryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Maîtrise d'une notion par un enfant : score de 0 à 100 et boîte de révision Leitner.
 */
#[Table('notion_mastery')]
#[Fillable(['child_id', 'notion_id', 'score', 'boite_leitner', 'prochaine_revision', 'derniere_activite'])]
class NotionMastery extends Model
{
    /** @use HasFactory<NotionMasteryFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'boite_leitner' => 'integer',
            'prochaine_revision' => 'immutable_date',
            'derniere_activite' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Child, $this>
     */
    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    /**
     * @return BelongsTo<Notion, $this>
     */
    public function notion(): BelongsTo
    {
        return $this->belongsTo(Notion::class);
    }

    public function palier(): Palier
    {
        return Palier::depuisScore($this->score);
    }
}
