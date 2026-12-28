<?php

namespace App\Filament\Widgets;

use App\Models\Brand;
use App\Support\BrandDashboardStats;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class AwardsVsQuotaChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Ganadores vs. cupo';

    protected ?string $description = 'Premios asignados (sin anulados) contra el cupo diario, últimos 14 días';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        /** @var Brand $brand */
        $brand = Filament::getTenant();
        $data = BrandDashboardStats::awardsVsQuotaByDay($brand);

        return [
            'datasets' => [
                ['label' => 'Ganadores', 'data' => array_column($data, 'awarded'), 'backgroundColor' => '#f97316'],
                ['label' => 'Cupo', 'data' => array_column($data, 'quota'), 'backgroundColor' => '#d4d4d8'],
            ],
            'labels' => array_map(fn ($d) => CarbonImmutable::parse($d)->locale('es')->isoFormat('dd D/M'), array_keys($data)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
