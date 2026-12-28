<?php

namespace App\Filament\Resources\BrandUsers;

use App\Filament\Resources\BrandUsers\Pages\ListBrandUsers;
use App\Filament\Resources\BrandUsers\Tables\BrandUsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Usuarios de la marca actual (vía User::brands(), belongsToMany).
 * Solo para administradores de la marca y super admin. Altas, cambios y bajas
 * pasan por las Actions de App\Actions\Brands.
 */
class BrandUserResource extends Resource
{
    protected static ?string $model = User::class;

    /**
     * Sin el scope automático de Filament: registraría un scope GLOBAL sobre User durante las
     * requests del panel (y adjuntaría a la marca todo usuario creado), lo que rompe buscar una
     * cuenta existente por correo o a un super admin que no pertenece a la marca. El filtro por
     * marca va explícito en getEloquentQuery().
     */
    protected static bool $isScopedToTenant = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $slug = 'usuarios';

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?string $navigationLabel = 'Usuarios';

    protected static ?int $navigationSort = 20;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canManageBrand(Filament::getTenant()?->getKey());
    }

    /** Agrega el rol en la marca actual como columna (`brand_role`). */
    public static function getEloquentQuery(): Builder
    {
        $tenantId = Filament::getTenant()?->getKey();

        return parent::getEloquentQuery()
            ->whereHas('brands', fn (Builder $query) => $query->whereKey($tenantId))
            ->addSelect(['users.*', 'brand_role' => DB::table('brand_user')
                ->select('role')
                ->whereColumn('brand_user.user_id', 'users.id')
                ->where('brand_user.brand_id', $tenantId)
                ->limit(1)]);
    }

    public static function table(Table $table): Table
    {
        return BrandUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBrandUsers::route('/'),
        ];
    }
}
