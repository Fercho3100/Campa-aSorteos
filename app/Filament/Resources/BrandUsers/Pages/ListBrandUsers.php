<?php

namespace App\Filament\Resources\BrandUsers\Pages;

use App\Actions\Brands\AddBrandUser;
use App\Enums\BrandRole;
use App\Filament\Resources\BrandUsers\BrandUserResource;
use App\Filament\Resources\BrandUsers\Tables\BrandUsersTable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ListRecords;

class ListBrandUsers extends ListRecords
{
    protected static string $resource = BrandUserResource::class;

    public function getSubheading(): ?string
    {
        return 'Personas con acceso al panel de '.Filament::getTenant()->name.'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addUser')
                ->label('Agregar usuario')
                ->icon('heroicon-o-user-plus')
                ->modalHeading('Agregar usuario a la marca')
                ->modalSubmitActionLabel('Agregar')
                ->modalDescription('Si el correo ya tiene cuenta (por ejemplo, alguien que atiende otra marca), solo se le da acceso a esta; su nombre y contraseña no cambian.')
                ->schema([
                    TextInput::make('email')->label('Correo')->email()->required()->maxLength(150),
                    TextInput::make('name')->label('Nombre')->maxLength(150)->helperText('Solo para cuentas nuevas.'),
                    TextInput::make('password')->label('Contraseña')->password()->revealable()->minLength(10)->maxLength(255)
                        ->helperText('Solo para cuentas nuevas. Mínimo 10 caracteres; compartila por un canal seguro.'),
                    Radio::make('role')->label('Rol')->options(BrandRole::class)->default(BrandRole::Member->value)->required(),
                ])
                ->action(fn (array $data, Action $action, AddBrandUser $add) => BrandUsersTable::run(
                    $action,
                    fn () => $add->handle(auth()->user(), Filament::getTenant(), $data),
                    'Usuario agregado',
                )),
        ];
    }
}
