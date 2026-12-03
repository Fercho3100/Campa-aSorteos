<?php

namespace App\Actions\Brands;

use App\Enums\BrandRole;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Cambia el rol de un usuario en la marca y, si la cuenta es solo de esta marca, su nombre
 * o contraseña. Una cuenta que también trabaja con otras marcas (o un super admin) la cambia
 * solo su dueño desde «Mi perfil»: si no, el admin de una marca tomaría la cuenta de otra.
 */
class UpdateBrandUser
{
    /** @param array{role: string|BrandRole, name?: ?string, password?: ?string} $data */
    public function handle(User $by, Brand $brand, User $user, array $data): User
    {
        Gate::forUser($by)->authorize('update', $brand);

        $data['role'] = $data['role'] instanceof BrandRole ? $data['role']->value : ($data['role'] ?? null);

        $data = Validator::make($data, [
            'role' => ['required', Rule::enum(BrandRole::class)],
            'name' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:10', 'max:255'],
        ], [], ['role' => 'rol', 'name' => 'nombre', 'password' => 'contraseña'])->validate();

        return DB::transaction(function () use ($by, $brand, $user, $data) {
            Brand::query()->whereKey($brand->id)->lockForUpdate()->first();

            $current = $user->brandRole($brand->id);
            if ($current === null) {
                throw new InvalidArgumentException('Ese usuario no pertenece a la marca.');
            }

            $role = BrandRole::from($data['role']);
            if ($current === BrandRole::Admin && $role !== BrandRole::Admin && self::adminCount($brand) <= 1) {
                throw new InvalidArgumentException('La marca necesita al menos un administrador.');
            }

            $account = array_filter(['name' => $data['name'] ?? null, 'password' => $data['password'] ?? null], 'filled');
            $nameChanges = isset($account['name']) && $account['name'] !== $user->name;
            if (($nameChanges || isset($account['password'])) && ! self::canEditAccount($by, $brand, $user)) {
                throw new InvalidArgumentException('Esta cuenta también trabaja con otras marcas: solo su dueño puede cambiar el nombre o la contraseña.');
            }

            $brand->users()->updateExistingPivot($user->id, ['role' => $role->value]);
            if ($account) {
                $user->update($account);
            }

            return $user;
        });
    }

    /** Nombre y contraseña: el super admin, la persona misma o el admin de su única marca. */
    public static function canEditAccount(User $by, Brand $brand, User $user): bool
    {
        if ($by->is_super_admin || $by->is($user)) {
            return true;
        }

        return ! $user->is_super_admin
            && $by->canManageBrand($brand->id)
            && ! $user->brands()->where('brands.id', '!=', $brand->id)->exists();
    }

    public static function adminCount(Brand $brand): int
    {
        return $brand->users()->wherePivot('role', BrandRole::Admin->value)->count();
    }
}
