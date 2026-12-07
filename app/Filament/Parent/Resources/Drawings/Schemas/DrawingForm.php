<?php

namespace App\Filament\Parent\Resources\Drawings\Schemas;

use App\Models\Drawing;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DrawingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Le dessin')
                    ->schema([
                        TextEntry::make('enfant')
                            ->label('Enfant')
                            ->state(fn (Drawing $record): string => $record->enfant()->prenom),
                        TextEntry::make('consigne')
                            ->label('Consigne')
                            ->state(fn (Drawing $record): string => $record->attempt->exercise->payload['consigne']),
                        TextEntry::make('created_at')
                            ->label('Envoyé le')
                            ->dateTime('d/m/Y à H:i'),
                        ImageEntry::make('image')
                            ->hiddenLabel()
                            ->state(fn (Drawing $record): string => route('dessins.image', $record))
                            ->imageWidth('100%')
                            ->imageHeight('auto')
                            ->extraImgAttributes(['alt' => 'Dessin de l’enfant', 'class' => 'rounded-lg border border-gray-300 bg-white']),
                    ]),
                Section::make('Correction')
                    ->description('Le dessin ne compte dans la progression qu’une fois corrigé : le résultat est la part des critères cochés.')
                    ->schema([
                        CheckboxList::make('criteres')
                            ->label('Critères remplis')
                            ->options(fn (Drawing $record): array => $record->attempt->exercise->payload['criteres'] ?? [])
                            ->bulkToggleable(),
                        ToggleButtons::make('note_parent')
                            ->label('Étoiles')
                            ->options(array_combine(
                                range(1, Drawing::NOTE_MAX),
                                array_map(fn (int $etoiles): string => str_repeat('★', $etoiles), range(1, Drawing::NOTE_MAX)),
                            ))
                            ->inline(),
                        Textarea::make('commentaire_parent')
                            ->label('Commentaire pour l’enfant')
                            ->rows(3)
                            ->maxLength(1000),
                    ]),
            ]);
    }
}
