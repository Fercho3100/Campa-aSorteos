<?php

namespace App\Filament\Resources\BrandUsers\Tables;

use App\Actions\Brands\RemoveBrandUser;
use App\Actions\Brands\UpdateBrandUser;
use App\Enums\BrandRole;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use InvalidArgumentException;

class BrandUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nombre')->searchable()->sortable()
                    ->description(fn (User $record) => $record->is(auth()->user()) ? 'Vos' : null),
                TextColumn::make('email')->label('Correo')->searchable()->copyable(),
                TextColumn::make('brand_role')->label('Rol')->badge()
                    ->formatStateUsing(fn (?string $state) => BrandRole::tryFrom((string) $state)?->getLabel())
                    ->color(fn (?string $state) => BrandRole::tryFrom((string) $state)?->getColor()),
                TextColumn::make('other_brands')->label('Otras marcas')
                    ->state(fn (User $record) => $record->is_super_admin ? 'Super admin' : $record->brands()->where('brands.id', '!=', Filament::getTenant()->getKey())->count())
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('editUser')
                    ->label('Editar')
                    ->icon('heroicon-o-pencil-square')
                    ->modalHeading(fn (User $record) => "Editar a {$record->name}")
                    ->modalSubmitActionLabel('Guardar')
                    ->fillForm(fn (User $record) => ['role' => $record->brand_role, 'name' => $record->name])
                    ->schema(fn (User $record) => [
                        Radio::make('role')->label('Rol')->options(BrandRole::class)->required(),
                        ...(UpdateBrandUser::canEditAccount(auth()->user(), Filament::getTenant(), $record) ? [
                            TextInput::make('name')->label('Nombre')->required()->maxLength(150),
                            TextInput::make('password')->label('Nueva contraseña')->password()->revealable()->minLength(10)->maxLength(255)
                                ->helperText('Dejala vacía para no cambiarla.'),
                        ] : []),
                    ])
                    ->modalDescription(fn (User $record) => UpdateBrandUser::canEditAccount(auth()->user(), Filament::getTenant(), $record)
                        ? null : 'Esta cuenta también trabaja con otras marcas: el nombre y la contraseña los cambia su dueño desde «Mi perfil».')
                    ->action(fn (User $record, array $data, Action $action, UpdateBrandUser $update) => self::run(
                        $action,
                        fn () => $update->handle(auth()->user(), Filament::getTenant(), $record, $data),
                        'Usuario actualizado',
                    )),
                Action::make('removeUser')
                    ->label('Quitar')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->hidden(fn (User $record) => $record->is(auth()->user()))
                    ->requiresConfirmation()
                    ->modalHeading(fn (User $record) => "Quitar a {$record->name} de la marca")
                    ->modalDescription('Pierde el acceso a esta marca. La cuenta no se borra: lo que hizo queda en la auditoría.')
                    ->modalSubmitActionLabel('Quitar')
                    ->action(fn (User $record, Action $action, RemoveBrandUser $remove) => self::run(
                        $action,
                        fn () => $remove->handle(auth()->user(), Filament::getTenant(), $record),
                        'Usuario quitado de la marca',
                    )),
            ]);
    }

    public static function run(Action $action, callable $fn, string $ok): void
    {
        try {
            $fn();
        } catch (InvalidArgumentException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $action->halt();

            return;
        }

        Notification::make()->success()->title($ok)->send();
    }
}
