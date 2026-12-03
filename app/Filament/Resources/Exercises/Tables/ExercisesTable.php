<?php

namespace App\Filament\Resources\Exercises\Tables;

use App\Exercises\RegistreTypes;
use App\Exercises\StatutExercice;
use App\Filament\Resources\Exercises\Schemas\ExerciseForm;
use App\Models\Exercise;
use App\Models\Subject;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class ExercisesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('enonce')
                    ->label('Énoncé')
                    ->state(fn (Exercise $record): string => $record->enonce())
                    ->limit(80)
                    ->wrap(),
                TextColumn::make('notion.titre')
                    ->label('Notion')
                    ->description(fn (Exercise $record): string => $record->notion->domain->subject->nom)
                    ->searchable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state, RegistreTypes $registre): string => $registre->options()[$state] ?? $state),
                TextColumn::make('difficulte')
                    ->label('Difficulté')
                    ->formatStateUsing(fn (int $state): string => ExerciseForm::DIFFICULTES[$state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('statut')
                    ->badge()
                    ->formatStateUsing(fn (StatutExercice $state): string => $state->libelle())
                    ->color(fn (StatutExercice $state): string => match ($state) {
                        StatutExercice::Valide => 'success',
                        StatutExercice::Rejete => 'danger',
                        StatutExercice::Brouillon => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('matiere')
                    ->label('Matière')
                    ->options(fn (): array => Subject::query()->orderBy('ordre')->pluck('nom', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, string $matiere): Builder => $query->whereRelation('notion.domain', 'subject_id', $matiere),
                    )),
                SelectFilter::make('type')
                    ->options(fn (RegistreTypes $registre): array => $registre->options()),
                SelectFilter::make('statut')
                    ->options(ExerciseForm::statuts()),
            ])
            ->recordActions([
                Action::make('apercu')
                    ->label('Aperçu')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (Exercise $record): string => $record->notion->titre)
                    ->modalContent(fn (Exercise $record): View => view('filament.exercices.apercu', ['exercice' => $record]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer'),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
