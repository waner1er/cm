<?php

namespace App\Filament\Resources\Exercises;

use App\Filament\Resources\Exercises\Pages\ManageExercises;
use App\Filament\Resources\Exercises\Schemas\ExerciseForm;
use App\Filament\Resources\Exercises\Tables\ExercisesTable;
use App\Models\Exercise;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Banque d'exercices : saisie manuelle, ajustements et aperçu tel que l'enfant le voit.
 */
class ExerciseResource extends Resource
{
    protected static ?string $model = Exercise::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|UnitEnum|null $navigationGroup = 'Exercices';

    protected static ?string $modelLabel = 'exercice';

    /**
     * Les exercices des générateurs ne se relisent pas : ils restent hors de l'admin.
     *
     * @return Builder<Exercise>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->rediges()->with('notion.domain.subject');
    }

    public static function form(Schema $schema): Schema
    {
        return ExerciseForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ExercisesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExercises::route('/'),
        ];
    }
}
