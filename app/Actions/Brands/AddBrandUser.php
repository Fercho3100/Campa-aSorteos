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
 * Agrega un usuario a la marca. Si el correo ya existe (p. ej. una agencia que atiende
 * varias marcas) solo se le da acceso: su nombre y contraseña no se tocan.
 * Si no existe, se crea con el nombre y la contraseña indicados.
 */
class AddBrandUser
{
    /** @param array{email: string, role: string|BrandRole, name?: ?string, password?: ?string} $data */
    public function handle(User $by, Brand $brand, array $data): User
    {
        Gate::forUser($by)->authorize('update', $brand);

        $data['email'] = mb_strtolower(trim((string) ($data['email'] ?? '')));
        $data['role'] = $data['role'] instanceof BrandRole ? $data['role']->value : ($data['role'] ?? null);

        $data = Validator::make($data, [
            'email' => ['required', 'email', 'max:150'],
            'role' => ['required', Rule::enum(BrandRole::class)],
            'name' => ['nullable', 'string', 'max:150'],
            'password' => ['nullable', 'string', 'min:10', 'max:255'],
        ], [], ['email' => 'correo', 'role' => 'rol', 'name' => 'nombre', 'password' => 'contraseña'])->validate();

        return DB::transaction(function () use ($brand, $data) {
            // Serializa los cambios de usuarios de la marca (ver RemoveBrandUser: último administrador).
            Brand::query()->whereKey($brand->id)->lockForUpdate()->first();

            $user = User::query()->where('email', $data['email'])->first();

            if ($user && $brand->users()->whereKey($user->id)->exists()) {
                throw new InvalidArgumentException('Ese usuario ya pertenece a la marca.');
            }

            if (! $user) {
                if (blank($data['name'] ?? null) || blank($data['password'] ?? null)) {
                    throw new InvalidArgumentException('Para un usuario nuevo indicá nombre y contraseña (mínimo 10 caracteres).');
                }

                $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            }

            $brand->users()->attach($user->id, ['role' => $data['role']]);

            return $user;
        });
    }
}
