<?php

namespace App\Services;

use App\Enums\CampaignMode;
use App\Enums\EntryResult;
use App\Enums\LossReason;
use App\Models\Campaign;
use App\Models\Participant;
use App\Models\Prize;
use App\Models\PrizeQuota;
use App\Models\WinningMoment;
use App\Support\AllocationDecision;

/**
 * Decide si una participación gana y reserva el premio.
 *
 * DEBE ejecutarse dentro de una transacción (la abre App\Actions\RedeemCode).
 * Los cupos y premios se bloquean con SELECT ... FOR UPDATE y se vuelven a
 * verificar en PHP después del bloqueo, para que el resultado sea correcto
 * tanto en PostgreSQL como en MySQL bajo concurrencia.
 */
class PrizeAllocator
{
    private const MAX_LOCK_RETRIES = 3;

    public function decide(Campaign $campaign, Participant $participant): AllocationDecision
    {
        return match ($campaign->mode) {
            CampaignMode::InstantWin => $this->instantWin($campaign, $participant),
            CampaignMode::WinningMoments => $this->winningMoment($campaign, $participant),
            CampaignMode::ScheduledDraw => new AllocationDecision(EntryResult::PendingDraw),
        };
    }

    private function instantWin(Campaign $campaign, Participant $participant): AllocationDecision
    {
        if ($this->reachedWinLimit($campaign, $participant)) {
            return AllocationDecision::lost(LossReason::ParticipantWinLimit);
        }

        $threshold = $campaign->rollThreshold();
        $roll = random_int(1, 1_000_000);

        if ($roll > $threshold) {
            return AllocationDecision::lost(LossReason::ProbabilityRoll, $roll, $threshold);
        }

        // Ganó el roll: ahora necesita un cupo disponible hoy (y en la franja, si la hay).
        $local = $campaign->localNow();

        for ($i = 0; $i < self::MAX_LOCK_RETRIES; $i++) {
            $quota = PrizeQuota::query()
                ->where('campaign_id', $campaign->id)
                ->whereDate('date', $local->toDateString())
                ->whereColumn('awarded_count', '<', 'max_awards')
                ->where(function ($q) use ($local) {
                    $time = $local->format('H:i:s');
                    $q->whereNull('window_start')
                        ->orWhere(fn ($w) => $w->where('window_start', '<=', $time)->where('window_end', '>=', $time));
                })
                ->orderByRaw('(max_awards - awarded_count) desc')
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (! $quota) {
                break;
            }

            // Re-verificación post-lock (otra transacción pudo consumir el último cupo).
            if ($quota->awarded_count >= $quota->max_awards) {
                continue;
            }

            $prize = Prize::query()->whereKey($quota->prize_id)->lockForUpdate()->first();

            if (! $prize || $prize->awarded_count >= $prize->total_quantity) {
                // Premio agotado globalmente: este cupo ya no sirve. Se cierra para no reintentarlo.
                $quota->update(['max_awards' => $quota->awarded_count]);

                continue;
            }

            $quota->increment('awarded_count');
            $prize->increment('awarded_count');

            return new AllocationDecision(
                EntryResult::Won,
                prizeId: $prize->id,
                prizeQuotaId: $quota->id,
                roll: $roll,
                rollThreshold: $threshold,
            );
        }

        return AllocationDecision::lost(LossReason::NoQuotaAvailable, $roll, $threshold);
    }

    private function winningMoment(Campaign $campaign, Participant $participant): AllocationDecision
    {
        if ($this->reachedWinLimit($campaign, $participant)) {
            return AllocationDecision::lost(LossReason::ParticipantWinLimit);
        }

        for ($i = 0; $i < self::MAX_LOCK_RETRIES; $i++) {
            $moment = WinningMoment::query()
                ->where('campaign_id', $campaign->id)
                ->whereNull('claimed_at')
                ->where('moment_at', '<=', now())
                ->orderBy('moment_at')
                ->lockForUpdate()
                ->first();

            if (! $moment) {
                break;
            }

            if ($moment->claimed_at !== null) {
                continue;
            }

            $prize = Prize::query()->whereKey($moment->prize_id)->lockForUpdate()->first();

            if (! $prize || $prize->awarded_count >= $prize->total_quantity) {
                continue;
            }

            // claimed_by_entry_id se completa en RedeemCode cuando existe la Entry.
            $moment->update(['claimed_at' => now()]);
            $prize->increment('awarded_count');

            return new AllocationDecision(
                EntryResult::Won,
                prizeId: $prize->id,
                winningMomentId: $moment->id,
            );
        }

        return AllocationDecision::lost(LossReason::NoMomentOpen);
    }

    private function reachedWinLimit(Campaign $campaign, Participant $participant): bool
    {
        return $campaign->max_wins_per_participant !== null
            && $participant->winsCount() >= $campaign->max_wins_per_participant;
    }
}
