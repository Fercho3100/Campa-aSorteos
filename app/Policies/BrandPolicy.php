<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

/**
 * Crear marcas: solo el super admin. Editar la marca (y administrar sus usuarios):
 * super admin o administrador de esa marca. Las marcas no se borran desde el panel.
 */
class BrandPolicy
{
    public function view(User $user, Brand $brand): bool
    {
        return $user->canAccessBrand($brand->id);
    }

    public function create(User $user): bool
    {
        return (bool) $user->is_super_admin;
    }

    public function update(User $user, Brand $brand): bool
    {
        return $user->canManageBrand($brand->id);
    }

    public function delete(User $user, Brand $brand): bool
    {
        return false;
    }
}
