<?php

namespace App\Actions\Participation;

use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\RedemptionAttempt;

/** Bitácora de intentos, fuera de la transacción principal (sobrevive a rollbacks). */
final class AttemptLogger
{
    public static function log(Campaign $campaign, ?Participant $participant, ActivationMethod $method, string $input, AttemptOutcome $outcome, ?string $ip): void
    {
        RedemptionAttempt::create([
            'campaign_id' => $campaign->id,
            'participant_id' => $participant?->id,
            'method' => $method,
            'input' => mb_substr($input, 0, 64),
            'outcome' => $outcome,
            'ip' => $ip,
        ]);
    }
}
