<?php

namespace App\Actions\Brands;

use App\Enums\BrandRole;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Quita el acceso de un usuario a la marca. Nunca borra la cuenta: puede pertenecer a otras
 * marcas y su nombre queda en la auditoría (facturas revisadas, premios entregados).
 */
class RemoveBrandUser
{
    public function handle(User $by, Brand $brand, User $user): void
    {
        Gate::forUser($by)->authorize('update', $brand);

        if ($by->is($user)) {
            throw new InvalidArgumentException('No podés quitarte a vos mismo de la marca.');
        }

        DB::transaction(function () use ($brand, $user) {
            Brand::query()->whereKey($brand->id)->lockForUpdate()->first();

            $role = $user->brandRole($brand->id);
            if ($role === null) {
                throw new InvalidArgumentException('Ese usuario no pertenece a la marca.');
            }

            if ($role === BrandRole::Admin && UpdateBrandUser::adminCount($brand) <= 1) {
                throw new InvalidArgumentException('La marca necesita al menos un administrador.');
            }

            $brand->users()->detach($user->id);
        });
    }
}
