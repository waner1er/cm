<?php

namespace App\Filament\Parent\Resources\Children;

use App\Filament\Parent\Resources\Children\Pages\ManageChildren;
use App\Models\Child;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Profils enfants du parent connecté (jamais ceux des autres parents).
 */
class ChildResource extends Resource
{
    protected static ?string $model = Child::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?string $recordTitleAttribute = 'prenom';

    protected static ?string $modelLabel = 'enfant';

    protected static ?string $pluralModelLabel = 'enfants';

    protected static ?string $navigationLabel = 'Mes enfants';

    /**
     * @return Builder<Child>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereBelongsTo(auth()->user());
    }

    public static function form(Schema $schema): Schema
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

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('prenom')
            ->columns([
                TextColumn::make('prenom')
                    ->label('Prénom')
                    ->searchable(),
                TextColumn::make('avatar')
                    ->label('Avatar')
                    ->formatStateUsing(fn (?string $state): string => Child::AVATARS[$state] ?? '—'),
                TextColumn::make('niveau'),
                TextColumn::make('created_at')
                    ->label('Créé le')
                    ->date('d/m/Y'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageChildren::route('/'),
        ];
    }
}
