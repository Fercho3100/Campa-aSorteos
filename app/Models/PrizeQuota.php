<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrizeQuota extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function prize(): BelongsTo { return $this->belongsTo(Prize::class); }
}
