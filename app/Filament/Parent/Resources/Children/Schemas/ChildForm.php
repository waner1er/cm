<?php

namespace App\Filament\Parent\Resources\Children\Schemas;

use App\Models\Child;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ChildForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('prenom')
                    ->label('Prénom')
                    ->required()
                    ->maxLength(50),
                Select::make('avatar')
                    ->label('Couleur de l’avatar')
                    ->options(Child::AVATARS)
                    ->default('bleu')
                    ->required(),
                TextInput::make('pin_hash')
                    ->label('Code PIN (4 chiffres)')
                    ->password()
                    ->revealable()
                    ->regex('/^\d{4}$/')
                    ->validationMessages(['regex' => 'Le code doit faire exactement 4 chiffres.'])
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->formatStateUsing(fn (): ?string => null)
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Laisser vide pour garder le code actuel.' : null),
                Select::make('niveau')
                    ->options(['CM1' => 'CM1'])
                    ->default('CM1')
                    ->selectablePlaceholder(false)
                    ->required(),
            ]);
    }
}
