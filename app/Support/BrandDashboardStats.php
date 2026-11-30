<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Models\Brand;
use App\Models\Campaign;
use App\Models\Entry;
use App\Models\Invoice;
use App\Models\PrizeQuota;

/**
 * Métricas de "hoy" para el escritorio de una marca. Solo lectura.
 * "Hoy" es el día local de cada campaña (Invariante 6), no el día UTC.
 */
final class BrandDashboardStats
{
    /** @return array{activations:int, awarded_today:int, quota_today:int, pending_invoices:int, pending_winning_invoices:int} */
    public static function for(Brand $brand): array
    {
        $campaigns = Campaign::withoutGlobalScopes()->where('brand_id', $brand->id)->whereNull('deleted_at')
            ->get(['id', 'timezone']);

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
        ];
    }
}
