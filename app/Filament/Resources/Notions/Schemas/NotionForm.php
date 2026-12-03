<?php

namespace App\Filament\Resources\Notions\Schemas;

use App\Models\Notion;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NotionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('titre')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Repeater::make('objectifs')
                    ->simple(Textarea::make('objectif')->required()->rows(2))
                    ->minItems(1)
                    ->required()
                    ->columnSpanFull(),
                Select::make('periode')
                    ->label('Période conseillée')
                    ->options(array_combine(Notion::PERIODES, Notion::PERIODES)),
                TextInput::make('reference_bo')
                    ->label('Référence BO')
                    ->maxLength(255),
                CheckboxList::make('types_exercices')
                    ->label('Types d’exercices adaptés')
                    ->options(array_combine(Notion::TYPES_EXERCICES, Notion::TYPES_EXERCICES))
                    ->columns(3)
                    ->minItems(1)
                    ->required()
                    ->columnSpanFull()
                    ->helperText('Les YAML de database/programme/ restent la source : reporter la modification dans le YAML, sinon le prochain import l’écrasera.'),
            ]);
    }
}
