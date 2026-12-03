<?php

namespace App\Filament\Resources\Notions\Tables;

use App\Models\Notion;
use App\Models\Subject;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NotionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->defaultGroup('domain.nom')
            ->columns([
                TextColumn::make('titre')
                    ->searchable()
                    ->description(fn (Notion $record): string => $record->slug),
                TextColumn::make('domain.subject.nom')
                    ->label('Matière')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('periode')
                    ->label('Période')
                    ->badge()
                    ->sortable(),
                TextColumn::make('objectifs')
                    ->listWithLineBreaks()
                    ->limitList(2)
                    ->expandableLimitedList()
                    ->wrap(),
                TextColumn::make('types_exercices')
                    ->label('Types')
                    ->badge()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('matiere')
                    ->label('Matière')
                    ->options(fn (): array => Subject::query()->orderBy('ordre')->pluck('nom', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, string $matiere): Builder => $query->whereRelation('domain', 'subject_id', $matiere),
                    )),
                SelectFilter::make('periode')
                    ->label('Période')
                    ->options(array_combine(Notion::PERIODES, Notion::PERIODES)),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
