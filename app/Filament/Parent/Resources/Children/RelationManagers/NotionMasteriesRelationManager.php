<?php

namespace App\Filament\Parent\Resources\Children\RelationManagers;

use App\Models\NotionMastery;
use App\Models\Subject;
use App\Progression\Palier;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Maîtrise de l'enfant notion par notion (lecture seule).
 */
class NotionMasteriesRelationManager extends RelationManager
{
    protected static string $relationship = 'notionMasteries';

    protected static ?string $title = 'Maîtrise par notion';

    protected static ?string $modelLabel = 'notion';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('notion.domain.subject'))
            ->columns([
                TextColumn::make('notion.domain.subject.nom')
                    ->label('Matière'),
                TextColumn::make('notion.titre')
                    ->label('Notion')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('palier')
                    ->label('Palier')
                    ->state(fn (NotionMastery $record): string => $record->palier()->libelle())
                    ->badge()
                    ->color(fn (NotionMastery $record): string => $record->palier()->couleurFilament()),
                TextColumn::make('score')
                    ->suffix(' / 100')
                    ->sortable(),
                TextColumn::make('prochaine_revision')
                    ->label('Prochaine révision')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('derniere_activite')
                    ->label('Dernière activité')
                    ->date('d/m/Y')
                    ->sortable(),
            ])
            ->defaultSort('derniere_activite', 'desc')
            ->filters([
                SelectFilter::make('matiere')
                    ->label('Matière')
                    ->options(fn (): array => Subject::query()->orderBy('ordre')->pluck('nom', 'id')->all())
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'],
                        fn (Builder $query, string $matiere) => $query->whereRelation('notion.domain', 'subject_id', $matiere),
                    )),
                SelectFilter::make('palier')
                    ->options(collect(Palier::cases())->mapWithKeys(fn (Palier $palier): array => [$palier->value => $palier->libelle()])->all())
                    ->query(fn (Builder $query, array $data) => $query->when(
                        Palier::tryFrom((string) $data['value']),
                        fn (Builder $query, Palier $palier) => $query->whereBetween('score', $palier->bornes()),
                    )),
            ]);
    }
}
