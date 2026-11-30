<?php

namespace App\Actions;

use App\Enums\CampaignMode;
use App\Enums\EntryResult;
use App\Enums\LossReason;
use App\Models\Campaign;
use App\Models\Draw;
use App\Models\DrawResult;
use App\Models\Entry;
use App\Models\Prize;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Sorteo auditable para la modalidad "sorteo en fecha definida".
 *
 * Orden de los boletos = HMAC-SHA256(entry_id, seed). La semilla se guarda en
 * `draws.seed`; con ella y la lista de participaciones elegibles cualquiera puede
 * reproducir el resultado. Cada persona gana a lo sumo una vez por sorteo, y se
 * respeta max_wins_per_participant acumulado de la campaña.
 *
 * NOTA de escala: carga ids en memoria. Para >2M participaciones, migrar a un
 * ordenamiento en BD (ver CLAUDE.md › Escala).
 */
class ExecuteDraw
{
    public function handle(
        Campaign $campaign,
        Prize $prize,
        int $winners,
        int $alternates = 0,
        ?User $by = null,
        bool $closeRemaining = false,
    ): Draw {
        if ($campaign->mode !== CampaignMode::ScheduledDraw) {
            throw new InvalidArgumentException('La campaña no es de sorteo en fecha definida.');
        }
        if ($campaign->draw_at && now()->lt($campaign->draw_at)) {
            throw new InvalidArgumentException('Aún no es la fecha del sorteo.');
        }
        if ((int) $prize->campaign_id !== (int) $campaign->id) {
            throw new InvalidArgumentException('El premio no pertenece a la campaña.');
        }

        return DB::transaction(function () use ($campaign, $prize, $winners, $alternates, $by, $closeRemaining) {
            // El stock se verifica con la fila bloqueada (Invariante 2): dos sorteos simultáneos
            // del mismo premio se serializan aquí y el segundo ve el awarded_count actualizado.
            $prize = Prize::query()->whereKey($prize->id)->lockForUpdate()->firstOrFail();

            if ($prize->remaining() < $winners) {
                throw new InvalidArgumentException('No hay suficientes unidades del premio.');
            }

            $seed = bin2hex(random_bytes(32));

            $eligible = Entry::query()
                ->where('campaign_id', $campaign->id)
                ->where('result', EntryResult::PendingDraw)
                ->lockForUpdate()
                ->get(['id', 'participant_id']);

            $priorWins = Entry::query()
                ->where('campaign_id', $campaign->id)
                ->where('result', EntryResult::Won)
                ->selectRaw('participant_id, count(*) as c')
                ->groupBy('participant_id')
                ->pluck('c', 'participant_id');

            $ordered = $eligible->sortBy(fn ($e) => hash_hmac('sha256', (string) $e->id, $seed))->values();

            $picked = [];
            $seen = [];
            $max = $campaign->max_wins_per_participant;

            foreach ($ordered as $entry) {
                if (count($picked) >= $winners + $alternates) {
                    break;
                }
                if (isset($seen[$entry->participant_id])) {
                    continue;
                }
                if ($max !== null && ($priorWins[$entry->participant_id] ?? 0) >= $max) {
                    continue;
                }
                $seen[$entry->participant_id] = true;
                $picked[] = $entry;
            }

            $draw = Draw::create([
                'campaign_id' => $campaign->id,
                'prize_id' => $prize->id,
                'winners_count' => min($winners, count($picked)),
                'alternates_count' => max(0, count($picked) - $winners),
                'seed' => $seed,
                'eligible_count' => $eligible->count(),
                'executed_at' => now(),
                'executed_by' => $by?->id,
            ]);

            foreach ($picked as $i => $entry) {
                $isAlternate = $i >= $winners;

                DrawResult::create([
                    'draw_id' => $draw->id,
                    'entry_id' => $entry->id,
                    'position' => $i + 1,
                    'is_alternate' => $isAlternate,
                ]);

                if (! $isAlternate) {
                    $full = Entry::find($entry->id);
                    $full->update(['result' => EntryResult::Won, 'prize_id' => $prize->id]);
                    $prize->increment('awarded_count');
                    CreateAward::for($full, $campaign);
                }
            }

            if ($closeRemaining) {
                Entry::query()
                    ->where('campaign_id', $campaign->id)
                    ->where('result', EntryResult::PendingDraw)
                    ->update(['result' => EntryResult::Lost, 'loss_reason' => LossReason::NotSelectedInDraw]);
            }

            return $draw;
        });
    }
}
