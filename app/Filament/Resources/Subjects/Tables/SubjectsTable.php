<?php

namespace App\Filament\Resources\Subjects\Tables;

use App\Models\Subject;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SubjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->columns([
                TextColumn::make('ordre')
                    ->sortable(),
                TextColumn::make('nom')
                    ->formatStateUsing(fn (string $state, Subject $record): string => trim("{$record->icone} {$state}"))
                    ->searchable(),
                TextColumn::make('slug'),
                TextColumn::make('domains_count')
                    ->label('Domaines')
                    ->counts('domains'),
                TextColumn::make('notions_count')
                    ->label('Notions')
                    ->counts('notions'),
                TextColumn::make('reference_bo')
                    ->label('Référence BO')
                    ->toggleable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
