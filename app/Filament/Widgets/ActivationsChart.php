<?php

namespace App\Filament\Widgets;

use App\Models\Brand;
use App\Support\BrandDashboardStats;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class ActivationsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Activaciones por día';

    protected ?string $description = 'Códigos y facturas registrados, últimos 14 días';

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        /** @var Brand $brand */
        $brand = Filament::getTenant();
        $data = BrandDashboardStats::activationsByDay($brand);

        return [
            'datasets' => [[
                'label' => 'Activaciones',
                'data' => array_values($data),
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => array_map(fn ($d) => CarbonImmutable::parse($d)->locale('es')->isoFormat('dd D/M'), array_keys($data)),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
