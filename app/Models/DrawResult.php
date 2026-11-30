<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DrawResult extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_alternate' => 'boolean'];
    }

    public function draw(): BelongsTo { return $this->belongsTo(Draw::class); }
    public function entry(): BelongsTo { return $this->belongsTo(Entry::class); }
}
