<?php

namespace App\Support;

use App\Models\Award;
use App\Models\Entry;

final class RedemptionResult
{
    public function __construct(
        public readonly Entry $entry,
        public readonly ?Award $award = null,
    ) {}

    public function won(): bool
    {
        return $this->award !== null;
    }
}
