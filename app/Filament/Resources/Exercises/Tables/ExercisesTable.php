<?php

namespace App\Filament\Resources\Exercises\Tables;

use App\Exercises\RegistreTypes;
use App\Exercises\StatutExercice;
use App\Filament\Resources\Exercises\Schemas\ExerciseForm;
use App\Models\Exercise;
use App\Models\Subject;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ExercisesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ref')
            ->columns([
                TextColumn::make('ref')
                    ->label('Référence')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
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
                SelectFilter::make('notion')
                    ->relationship('notion', 'titre')
                    ->searchable(),
                SelectFilter::make('type')
                    ->options(fn (RegistreTypes $registre): array => $registre->options()),
                SelectFilter::make('statut')
                    ->options(ExerciseForm::statuts())
                    ->default(StatutExercice::Brouillon->value),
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
                Action::make('valider')
                    ->label('Valider')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (Exercise $record): bool => $record->statut !== StatutExercice::Valide)
                    ->action(fn (Exercise $record) => $record->update(['statut' => StatutExercice::Valide, 'motif_rejet' => null]))
                    ->successNotificationTitle('Exercice validé'),
                Action::make('rejeter')
                    ->label('Rejeter')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (Exercise $record): bool => $record->statut !== StatutExercice::Rejete)
                    ->schema([
                        Textarea::make('motif_rejet')
                            ->label('Motif')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(fn (Exercise $record, array $data) => $record->update(['statut' => StatutExercice::Rejete, 'motif_rejet' => $data['motif_rejet']]))
                    ->successNotificationTitle('Exercice rejeté'),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('valider')
                        ->label('Valider la sélection')
                        ->icon(Heroicon::OutlinedCheck)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['statut' => StatutExercice::Valide, 'motif_rejet' => null]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
