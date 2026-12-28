<?php

namespace App\Models;

use App\Enums\BrandRole;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable implements FilamentUser, HasTenants
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'is_super_admin'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    public function brands(): BelongsToMany
    {
        return $this->belongsToMany(Brand::class)->withPivot('role')->withTimestamps();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_super_admin || $this->brands()->exists();
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->is_super_admin ? Brand::all() : $this->brands;
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->canAccessBrand($tenant->getKey());
    }

    /** Base de todas las policies: el super admin entra a todas las marcas; el resto, solo a las suyas. */
    public function canAccessBrand(int|string|null $brandId): bool
    {
        if ($brandId === null) {
            return false;
        }

        return $this->is_super_admin || $this->brands()->whereKey($brandId)->exists();
    }

    /** Rol en la marca (null si no pertenece). El super admin no necesita pertenecer. */
    public function brandRole(int|string|null $brandId): ?BrandRole
    {
        if ($brandId === null) {
            return null;
        }

        $role = $this->brands()->whereKey($brandId)->value('brand_user.role');

        return $role === null ? null : BrandRole::tryFrom($role);
    }

    /** Puede editar la marca y administrar sus usuarios. */
    public function canManageBrand(int|string|null $brandId): bool
    {
        return $brandId !== null && ($this->is_super_admin || $this->brandRole($brandId) === BrandRole::Admin);
    }
}
