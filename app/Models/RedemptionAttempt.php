<?php

namespace App\Models;

use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RedemptionAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['outcome' => AttemptOutcome::class, 'method' => ActivationMethod::class];
    }

    public function campaign(): BelongsTo { return $this->belongsTo(Campaign::class); }
    public function participant(): BelongsTo { return $this->belongsTo(Participant::class); }
}
