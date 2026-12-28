<?php

namespace App\Filament\Tenancy;

use App\Actions\Brands\CreateBrand;
use App\Models\Brand;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\RegisterTenant;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** «Nueva marca» en el selector de marcas. Solo super admin (BrandPolicy::create). */
class RegisterBrand extends RegisterTenant
{
    public static function getLabel(): string
    {
        return 'Nueva marca';
    }

    public static function canView(): bool
    {
        return auth()->user()?->can('create', Brand::class) ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(150)
                ->live(onBlur: true)
                ->afterStateUpdated(fn (?string $state, ?string $old, Set $set, Get $get) => blank($get('slug')) || $get('slug') === Str::slug((string) $old)
                    ? $set('slug', Str::slug((string) $state)) : null),
            TextInput::make('slug')->label('Dirección del panel')->required()->maxLength(60)
                ->prefix('/admin/')
                ->helperText('Solo minúsculas, números y guiones. No se puede cambiar después.')
                ->rules(fn () => CreateBrand::slugRules())
                ->dehydrateStateUsing(fn (?string $state) => Str::slug((string) $state)),
            TextInput::make('legal_name')->label('Razón social')->maxLength(150),
            FileUpload::make('logo_path')->label('Logo')->image()->disk('public')->directory('brands')->maxSize(2048),
        ]);
    }

    protected function handleRegistration(array $data): Model
    {
        return app(CreateBrand::class)->handle(auth()->user(), $data);
    }
}
