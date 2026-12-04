<?php

namespace App\Support;

use App\Enums\AttemptOutcome;
use App\Enums\AwardStatus;
use App\Enums\InvoiceStatus;
use App\Models\Award;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Invoice;
use App\Models\PrizeQuota;
use App\Models\RedemptionAttempt;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Métricas del escritorio de una marca. Solo lectura.
 *
 * "Día" es siempre el día local de cada campaña (Invariante 6): los conteos se hacen
 * con los límites UTC de cada día local, así funciona igual en SQLite y PostgreSQL
 * sin convertir zonas horarias en SQL.
 *
 * Las consultas no dependen del scope de tenancy de Filament: filtran por marca explícitamente.
 */
final class BrandDashboardStats
{
    /** @return array{activations:int, awarded_today:int, quota_today:int, pending_invoices:int, pending_winning_invoices:int, pending_delivery:int} */
    public static function for(Brand $brand): array
    {
        $campaigns = self::campaigns($brand);

        $activations = 0;
        $awarded = 0;
        $quota = 0;

        foreach ($campaigns as $campaign) {
            $today = $campaign->localNow();

            $activations += Entry::where('campaign_id', $campaign->id)
                ->where('created_at', '>=', $today->startOfDay()->utc())
                ->count();

            $row = PrizeQuota::where('campaign_id', $campaign->id)
                ->whereDate('date', $today->toDateString())
                ->selectRaw('coalesce(sum(awarded_count), 0) as awarded, coalesce(sum(max_awards), 0) as max')
                ->first();

            $awarded += (int) $row->awarded;
            $quota += (int) $row->max;
        }

        $pending = Invoice::withoutGlobalScopes()
            ->whereIn('campaign_id', $campaigns->pluck('id'))
            ->where('status', InvoiceStatus::Pending);

        return [
            'activations' => $activations,
            'awarded_today' => $awarded,
            'quota_today' => $quota,
            'pending_invoices' => (clone $pending)->count(),
            'pending_winning_invoices' => (clone $pending)->whereHas('entry', fn ($q) => $q->where('result', 'won'))->count(),
            'pending_delivery' => Award::withoutGlobalScopes()
                ->whereIn('campaign_id', $campaigns->pluck('id'))
                ->whereIn('status', [AwardStatus::PendingValidation, AwardStatus::Validated])
                ->count(),
        ];
    }

    /**
     * Participaciones por día local, de los últimos $days días (hoy incluido).
     *
     * @return array<string,int> 'Y-m-d' => cantidad
     */
    public static function activationsByDay(Brand $brand, int $days = 14): array
    {
        return self::perLocalDay($brand, $days, fn (Campaign $c) => Entry::where('campaign_id', $c->id));
    }

    /**
     * Premios asignados (sin contar los anulados) contra el cupo de cada día local.
     *
     * @return array<string,array{awarded:int, quota:int}>
     */
    public static function awardsVsQuotaByDay(Brand $brand, int $days = 14): array
    {
        $awarded = self::perLocalDay($brand, $days, fn (Campaign $c) => Award::withoutGlobalScopes()
            ->where('campaign_id', $c->id)
            ->where('status', '!=', AwardStatus::Rejected));

        $quota = array_fill_keys(array_keys($awarded), 0);
        $ids = self::campaigns($brand)->pluck('id');
        PrizeQuota::whereIn('campaign_id', $ids)
            ->whereDate('date', '>=', array_key_first($quota))
            ->whereDate('date', '<=', array_key_last($quota))
            ->get(['date', 'max_awards'])
            ->each(function (PrizeQuota $q) use (&$quota) {
                $key = $q->date->toDateString();
                if (isset($quota[$key])) {
                    $quota[$key] += $q->max_awards;
                }
            });

        return collect($awarded)->map(fn ($n, $day) => ['awarded' => $n, 'quota' => $quota[$day]])->all();
    }

    /**
     * IPs con intentos fallidos en las últimas $hours horas (antifraude).
     *
     * @return Builder<RedemptionAttempt>
     */
    public static function failedAttemptsByIpQuery(Brand $brand, int $hours = 24): Builder
    {
        return RedemptionAttempt::query()
            ->whereIn('campaign_id', self::campaigns($brand)->pluck('id'))
            ->where('outcome', '!=', AttemptOutcome::Accepted)
            ->where('created_at', '>=', now()->subHours($hours))
            ->whereNotNull('ip')
            ->groupBy('ip')
            // min(id) como clave de fila: Filament necesita una clave por registro.
            ->selectRaw('min(id) as id, ip, count(*) as failed, count(distinct participant_id) as participants, max(created_at) as last_attempt_at');
    }

    /**
     * @param  callable(Campaign): Builder  $query
     * @return array<string,int>
     */
    private static function perLocalDay(Brand $brand, int $days, callable $query): array
    {
        // Eje de días según la zona por defecto de la plataforma; cada campaña cuenta con sus propios límites.
        $axisToday = CarbonImmutable::now('America/Costa_Rica')->startOfDay();
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $out[$axisToday->subDays($i)->toDateString()] = 0;
        }

        foreach (self::campaigns($brand) as $campaign) {
            foreach (array_keys($out) as $day) {
                $start = CarbonImmutable::parse($day, $campaign->timezone)->startOfDay();
                if ($start->gt($campaign->ends_at) || $start->addDay()->lte($campaign->starts_at)) {
                    continue;
                }

                $out[$day] += $query($campaign)
                    ->where('created_at', '>=', $start->utc())
                    ->where('created_at', '<', $start->addDay()->utc())
                    ->count();
            }
        }

        return $out;
    }

    /** @return Collection<int,Campaign> */
    private static function campaigns(Brand $brand): Collection
    {
        return Campaign::withoutGlobalScopes()
            ->where('brand_id', $brand->id)
            ->whereNull('deleted_at')
            ->get(['id', 'timezone', 'starts_at', 'ends_at']);
    }
}
