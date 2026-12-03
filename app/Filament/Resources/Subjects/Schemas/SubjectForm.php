<?php

namespace App\Filament\Resources\Subjects\Schemas;

use App\Models\Subject;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SubjectForm
{
    public static function configure(Schema $schema): Schema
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
}
