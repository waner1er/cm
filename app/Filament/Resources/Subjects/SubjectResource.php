<?php

namespace App\Filament\Resources\Subjects;

use App\Filament\Resources\Subjects\Pages\ManageSubjects;
use App\Models\Subject;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Matières du référentiel : lecture et petits ajustements d'affichage.
 */
class SubjectResource extends Resource
{
    protected static ?string $model = Subject::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Référentiel';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nom';

    protected static ?string $modelLabel = 'matière';

    protected static ?string $pluralModelLabel = 'matières';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('nom')
                    ->required()
                    ->maxLength(255),
                TextInput::make('icone')
                    ->label('Icône (emoji)')
                    ->maxLength(20),
                Select::make('couleur')
                    ->options(array_combine(Subject::COULEURS, array_map('ucfirst', Subject::COULEURS)))
                    ->required(),
                TextInput::make('ordre')
                    ->integer()
                    ->minValue(0)
                    ->required(),
                TextInput::make('reference_bo')
                    ->label('Référence BO')
                    ->maxLength(255)
                    ->columnSpanFull()
                    ->helperText('Les YAML de database/programme/ restent la source : reporter la modification dans le YAML, sinon le prochain import l’écrasera.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nom')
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

    public static function getPages(): array
    {
        return [
            'index' => ManageSubjects::route('/'),
        ];
    }
}
