<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Draw extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['executed_at' => 'datetime'];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function prize(): BelongsTo { return $this->belongsTo(Prize::class); }
    public function results(): HasMany { return $this->hasMany(DrawResult::class)->orderBy('position'); }
}
