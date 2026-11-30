<?php

namespace App\Models;

use App\Enums\AwardStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Award extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => AwardStatus::class,
            'claim_deadline' => 'datetime',
            'validated_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function entry(): BelongsTo { return $this->belongsTo(Entry::class); }
    public function prize(): BelongsTo { return $this->belongsTo(Prize::class); }
    public function participant(): BelongsTo { return $this->belongsTo(Participant::class); }
    public function handler(): BelongsTo { return $this->belongsTo(User::class, 'handled_by'); }
}
