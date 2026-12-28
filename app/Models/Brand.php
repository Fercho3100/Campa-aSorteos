<?php

namespace App\Models;

use Filament\Models\Contracts\HasAvatar;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;

class Brand extends Model implements HasAvatar
{
    protected $fillable = ['name', 'slug', 'legal_name', 'logo_path'];

    /**
     * Slugs que chocarían con rutas del panel (/admin/{slug}): registro de marca,
     * perfil, login, etc.
     */
    public const RESERVED_SLUGS = ['new', 'login', 'logout', 'profile', 'register', 'registration', 'password-reset', 'email-verification', 'admin'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    public function invoices(): HasManyThrough
    {
        return $this->hasManyThrough(Invoice::class, Campaign::class);
    }

    public function awards(): HasManyThrough
    {
        return $this->hasManyThrough(Award::class, Campaign::class);
    }

    /** Logo en el selector de marcas del panel. */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }
}
