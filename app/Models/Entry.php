<?php

namespace App\Models;

use App\Enums\ActivationMethod;
use App\Enums\EntryResult;
use App\Enums\LossReason;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Entry extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'result' => EntryResult::class,
            'loss_reason' => LossReason::class,
            'activation_method' => ActivationMethod::class,
            'answers' => 'array',
        ];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function participant(): BelongsTo { return $this->belongsTo(Participant::class); }
    public function code(): BelongsTo { return $this->belongsTo(Code::class); }
    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
    public function prize(): BelongsTo { return $this->belongsTo(Prize::class); }
    public function award(): HasOne { return $this->hasOne(Award::class); }
}
