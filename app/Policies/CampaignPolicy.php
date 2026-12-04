<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

/**
 * El tenancy de Filament ya filtra por marca; las policies son la segunda barrera
 * (rutas propias, acciones y cualquier acceso fuera del panel).
 */
class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return $user->canAccessBrand($campaign->brand_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return $user->canAccessBrand($campaign->brand_id);
    }

    /** Solo se archiva (soft delete) una campaña sin participaciones: lo demás es auditoría. */
    public function delete(User $user, Campaign $campaign): bool
    {
        return $user->canAccessBrand($campaign->brand_id) && ! $campaign->entries()->exists();
    }

    public function restore(User $user, Campaign $campaign): bool
    {
        return $user->canAccessBrand($campaign->brand_id);
    }

    /** Nunca: borraría en cascada participaciones, premios y bitácora (Invariante 4). */
    public function forceDelete(User $user, Campaign $campaign): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }
}
