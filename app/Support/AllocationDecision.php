<?php

namespace App\Support;

use App\Enums\EntryResult;
use App\Enums\LossReason;

/** Resultado del motor de asignación, antes de persistir la participación. */
final class AllocationDecision
{
    public function __construct(
        public readonly EntryResult $result,
        public readonly ?LossReason $lossReason = null,
        public readonly ?int $prizeId = null,
        public readonly ?int $prizeQuotaId = null,
        public readonly ?int $winningMomentId = null,
        public readonly ?int $roll = null,
        public readonly ?int $rollThreshold = null,
    ) {}

    public static function lost(LossReason $reason, ?int $roll = null, ?int $threshold = null): self
    {
        return new self(EntryResult::Lost, $reason, roll: $roll, rollThreshold: $threshold);
    }

    public function won(): bool
    {
        return $this->result === EntryResult::Won;
    }
}
