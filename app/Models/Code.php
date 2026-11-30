<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Code extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['redeemed_at' => 'datetime'];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function batch(): BelongsTo { return $this->belongsTo(CodeBatch::class, 'code_batch_id'); }
    public function participant(): BelongsTo { return $this->belongsTo(Participant::class); }
}
