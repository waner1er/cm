<?php

namespace App\Filament\Parent\Resources\Drawings\Pages;

use App\Filament\Parent\Resources\Drawings\DrawingResource;
use App\Models\Drawing;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditDrawing extends EditRecord
{
    protected static string $resource = DrawingResource::class;

    public function getTitle(): string
    {
        return 'Corriger le dessin';
    }

    /**
     * @param  array{criteres?: list<int|string>|null, note_parent?: int|string|null, commentaire_parent?: string|null}  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Drawing $record */
        $record->corriger(
            array_map(intval(...), $data['criteres'] ?? []),
            filled($data['note_parent'] ?? null) ? (int) $data['note_parent'] : null,
            $data['commentaire_parent'] ?? null,
        );

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'Correction enregistrée : le dessin compte maintenant dans la progression.';
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
