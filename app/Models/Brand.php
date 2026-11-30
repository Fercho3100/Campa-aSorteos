<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Brand extends Model
{
    protected $fillable = ['name', 'slug', 'legal_name', 'logo_path'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class);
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
}
