<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\Campaign;
use App\Models\User;

/** Se ven y se gestionan desde el panel; nunca se crean ni se borran a mano (Invariante 4). */
class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->canAccessBrand(Campaign::withoutGlobalScopes()->whereKey($invoice->campaign_id)->value('brand_id'));
    }

    /** Revisar / cambiar estado. La regla de negocio vive en las Actions. */
    public function update(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
