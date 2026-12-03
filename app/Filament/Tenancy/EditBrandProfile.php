<?php

namespace App\Filament\Tenancy;

use App\Actions\Brands\UpdateBrand;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Pages\Tenancy\EditTenantProfile;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

/** «Datos de la marca» en el selector de marcas. Admin de la marca o super admin (BrandPolicy::update). */
class EditBrandProfile extends EditTenantProfile
{
    public static function getLabel(): string
    {
        return 'Datos de la marca';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(150),
            TextInput::make('slug')->label('Dirección del panel')->prefix('/admin/')->disabled()->dehydrated(false)
                ->helperText('No se puede cambiar: es la dirección de los enlaces ya compartidos.'),
            TextInput::make('legal_name')->label('Razón social')->maxLength(150),
            FileUpload::make('logo_path')->label('Logo')->image()->disk('public')->directory('brands')->maxSize(2048),
        ]);
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(UpdateBrand::class)->handle(auth()->user(), $record, $data);
    }
}
