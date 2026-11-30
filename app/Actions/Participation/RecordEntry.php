<?php

namespace App\Actions\Participation;

use App\Actions\CreateAward;
use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Exceptions\RedemptionException;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Participant;
use App\Models\WinningMoment;
use App\Services\PrizeAllocator;
use App\Support\RedemptionResult;

/**
 * Núcleo común a todos los métodos de activación.
 *
 * Recibe una fuente ya validada y bloqueada (código o factura) y:
 * bloquea al participante → valida límite de participaciones → decide premio →
 * crea Entry y, si ganó, Award. DEBE llamarse dentro de DB::transaction().
 */
class RecordEntry
{
    public function __construct(private readonly PrizeAllocator $allocator) {}

    /** @param array{code_id?:int, invoice_id?:int} $source */
    public function handle(Campaign $campaign, Participant $participant, ActivationMethod $method, array $source, array $answers, ?string $ip): RedemptionResult
    {
        // Serializa activaciones simultáneas de la misma persona (dos pestañas, doble clic).
        $participant = Participant::query()->whereKey($participant->id)->lockForUpdate()->firstOrFail();

        if ($campaign->max_entries_per_participant !== null
            && $participant->entries()->count() >= $campaign->max_entries_per_participant) {
            throw new RedemptionException(AttemptOutcome::EntryLimit);
        }

        $decision = $this->allocator->decide($campaign, $participant);

        $entry = Entry::create([
            'campaign_id' => $campaign->id,
            'participant_id' => $participant->id,
            'activation_method' => $method,
            'code_id' => $source['code_id'] ?? null,
            'invoice_id' => $source['invoice_id'] ?? null,
            'result' => $decision->result,
            'loss_reason' => $decision->lossReason,
            'prize_id' => $decision->prizeId,
            'prize_quota_id' => $decision->prizeQuotaId,
            'winning_moment_id' => $decision->winningMomentId,
            'roll' => $decision->roll,
            'roll_threshold' => $decision->rollThreshold,
            'answers' => $answers ?: null,
            'ip' => $ip,
        ]);

        if (! $decision->won()) {
            return new RedemptionResult($entry);
        }

        if ($decision->winningMomentId) {
            WinningMoment::whereKey($decision->winningMomentId)->update(['claimed_by_entry_id' => $entry->id]);
        }

        return new RedemptionResult($entry, CreateAward::for($entry, $campaign));
    }
}
