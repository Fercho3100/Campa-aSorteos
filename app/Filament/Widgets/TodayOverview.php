<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Awards\AwardResource;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Brand;
use App\Support\BrandDashboardStats;
use Filament\Facades\Filament;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TodayOverview extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 1;

    protected ?string $heading = 'Hoy';

    protected ?string $pollingInterval = '30s';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        /** @var Brand $brand */
        $brand = Filament::getTenant();
        $s = BrandDashboardStats::for($brand);

        $quotaPct = $s['quota_today'] > 0 ? round($s['awarded_today'] * 100 / $s['quota_today']) : null;

        return [
            Stat::make('Activaciones de hoy', number_format($s['activations']))
                ->description('Códigos y facturas registrados')
                ->icon('heroicon-o-bolt'),
            Stat::make('Premios de hoy / cupo', "{$s['awarded_today']} / {$s['quota_today']}")
                ->description($quotaPct === null ? 'Sin cupos para hoy' : "{$quotaPct} % del cupo diario")
                ->color($quotaPct !== null && $quotaPct >= 100 ? 'success' : 'primary')
                ->icon('heroicon-o-gift'),
            Stat::make('Facturas pendientes de revisión', number_format($s['pending_invoices']))
                ->description("{$s['pending_winning_invoices']} ganadoras esperan aprobación")
                ->color($s['pending_winning_invoices'] > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-document-magnifying-glass')
                ->url(InvoiceResource::getUrl('index')),
            Stat::make('Premios pendientes de entrega', number_format($s['pending_delivery']))
                ->description('Por validar o validados, sin entregar')
                ->icon('heroicon-o-truck')
                ->url(AwardResource::getUrl('index')),
        ];
    }
}
