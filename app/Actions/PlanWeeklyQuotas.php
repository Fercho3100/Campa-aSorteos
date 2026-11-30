<?php

namespace App\Actions;

use App\Models\Campaign;
use App\Models\Prize;
use App\Models\PrizeQuota;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

/**
 * Convierte "máximo semanal repartido por días" en filas diarias de prize_quotas.
 *
 * Ejemplo de la propuesta (15/semana): [1 => 3, 3 => 5, 5 => 7]
 *   (ISO: 1 = lunes … 7 = domingo)
 *
 * Es idempotente para el futuro: borra y regenera solo los cupos de hoy en
 * adelante que todavía no han entregado premios; los días pasados no se tocan.
 */
class PlanWeeklyQuotas
{
    /**
     * @param  array<int,int>  $perWeekday  ISO weekday => máximo de premios ese día
     * @return array{days:int, total:int, exceeds_stock:bool}
     */
    public function handle(Campaign $campaign, Prize $prize, array $perWeekday, ?string $windowStart = null, ?string $windowEnd = null): array
    {
        $tz = $campaign->timezone;
        $today = CarbonImmutable::now($tz)->startOfDay();
        $start = CarbonImmutable::instance($campaign->starts_at)->setTimezone($tz)->startOfDay()->max($today);
        $end = CarbonImmutable::instance($campaign->ends_at)->setTimezone($tz)->startOfDay();

        return DB::transaction(function () use ($campaign, $prize, $perWeekday, $windowStart, $windowEnd, $start, $end, $today) {
            PrizeQuota::query()
                ->where('prize_id', $prize->id)
                ->whereDate('date', '>=', $today->toDateString())
                ->where('awarded_count', 0)
                ->delete();

            $days = 0;
            $total = 0;

            foreach (CarbonPeriod::create($start, $end) as $day) {
                $max = $perWeekday[$day->isoWeekday()] ?? 0;
                if ($max <= 0) {
                    continue;
                }

                PrizeQuota::create([
                    'campaign_id' => $campaign->id,
                    'prize_id' => $prize->id,
                    'date' => $day->toDateString(),
                    'window_start' => $windowStart,
                    'window_end' => $windowEnd,
                    'max_awards' => $max,
                ]);

                $days++;
                $total += $max;
            }

            return [
                'days' => $days,
                'total' => $total,
                // Un tope no garantiza entrega; pero si los cupos superan el stock, avisar.
                'exceeds_stock' => $total > $prize->remaining(),
            ];
        });
    }
}
