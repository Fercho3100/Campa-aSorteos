<?php

namespace App\Policies;

use App\Models\Award;
use App\Models\Campaign;
use App\Models\User;

/** Se ven y se gestionan desde el panel; nunca se crean ni se borran a mano (Invariante 4). */
class AwardPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Award $award): bool
    {
        return $user->canAccessBrand(Campaign::withoutGlobalScopes()->whereKey($award->campaign_id)->value('brand_id'));
    }

    /** Revisar / cambiar estado. La regla de negocio vive en las Actions. */
    public function update(User $user, Award $award): bool
    {
        return $this->view($user, $award);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Award $award): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
