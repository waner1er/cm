<?php

namespace App\Filament\Parent\Resources\Drawings\Tables;

use App\Exercises\StatutDessin;
use App\Models\Drawing;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DrawingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('Dessin')
                    ->state(fn (Drawing $record): string => route('dessins.image', $record))
                    ->imageHeight(56),
                TextColumn::make('enfant')
                    ->label('Enfant')
                    ->state(fn (Drawing $record): string => $record->enfant()->prenom),
                TextColumn::make('consigne')
                    ->label('Consigne')
                    ->state(fn (Drawing $record): string => $record->attempt->exercise->payload['consigne'])
                    ->limit(70)
                    ->wrap(),
                TextColumn::make('statut')
                    ->label('Statut')
                    ->formatStateUsing(fn (StatutDessin $state): string => $state->libelle())
                    ->badge()
                    ->color(fn (StatutDessin $state): string => $state === StatutDessin::EnAttente ? 'warning' : 'success'),
                TextColumn::make('created_at')
                    ->label('Envoyé le')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('statut')
                    ->label('Statut')
                    ->options(array_combine(
                        array_column(StatutDessin::cases(), 'value'),
                        array_map(fn (StatutDessin $statut): string => $statut->libelle(), StatutDessin::cases()),
                    ))
                    ->default(StatutDessin::EnAttente->value),
            ])
            ->recordActions([
                EditAction::make()->label('Corriger'),
            ]);
    }
}
