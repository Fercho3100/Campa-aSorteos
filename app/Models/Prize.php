<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prize extends Model
{
    protected $guarded = ['id'];

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function quotas(): HasMany { return $this->hasMany(PrizeQuota::class); }
    public function awards(): HasMany { return $this->hasMany(Award::class); }

    public function remaining(): int
    {
        return max(0, $this->total_quantity - $this->awarded_count);
    }
}
