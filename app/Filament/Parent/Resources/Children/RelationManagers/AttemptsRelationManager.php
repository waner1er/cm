<?php

namespace App\Filament\Parent\Resources\Children\RelationManagers;

use App\Models\Attempt;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Historique des réponses de l'enfant (lecture seule).
 */
class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';

    protected static ?string $title = 'Historique des réponses';

    protected static ?string $modelLabel = 'réponse';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('exercise.notion'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('exercise.notion.titre')
                    ->label('Notion')
                    ->wrap(),
                TextColumn::make('enonce')
                    ->label('Exercice')
                    ->state(fn (Attempt $record): string => $record->exercise->enonce())
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('reponse')
                    ->label('Réponse')
                    ->state(fn (Attempt $record): string => $record->reponseLisible())
                    ->limit(40),
                TextColumn::make('score')
                    ->label('Résultat')
                    ->formatStateUsing(fn (float $state, Attempt $record): string => $record->estEnAttente() ? 'À corriger' : round($state * 100).' %')
                    ->badge()
                    ->color(fn (float $state, Attempt $record): string => match (true) {
                        $record->estEnAttente() => 'gray',
                        $state >= 1 => 'success',
                        $state > 0 => 'warning',
                        default => 'danger',
                    }),
                IconColumn::make('indice_utilise')
                    ->label('Indice')
                    ->boolean(),
                TextColumn::make('duree_ms')
                    ->label('Durée')
                    ->formatStateUsing(fn (int $state): string => round($state / 1000).' s'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('erreurs')
                    ->label('Seulement les erreurs')
                    ->query(fn (Builder $query) => $query->whereNotNull('attempts.correct')->where('attempts.score', '<', 1)),
            ]);
    }
}
