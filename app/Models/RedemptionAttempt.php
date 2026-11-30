<?php

namespace App\Models;

use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use Illuminate\Database\Eloquent\Model;

class RedemptionAttempt extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['outcome' => AttemptOutcome::class, 'method' => ActivationMethod::class];
    }
}
