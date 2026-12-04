<?php

namespace App\Filament\Widgets;

use App\Models\Brand;
use App\Support\BrandDashboardStats;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Antifraude: IPs con más intentos fallidos (códigos inválidos, repetidos, facturas duplicadas…). */
class FailedAttemptsByIp extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        /** @var Brand $brand */
        $brand = Filament::getTenant();

        return $table
            ->heading('Intentos fallidos por IP (últimas 24 h)')
            ->query(fn (): Builder => BrandDashboardStats::failedAttemptsByIpQuery($brand))
            ->defaultSort('failed', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->emptyStateHeading('Sin intentos fallidos en las últimas 24 horas')
            ->columns([
                TextColumn::make('ip')->label('IP')->fontFamily('mono')->copyable(),
                TextColumn::make('failed')->label('Fallidos')->numeric()->sortable()
                    ->color(fn ($state) => $state >= 20 ? 'danger' : ($state >= 5 ? 'warning' : null)),
                TextColumn::make('participants')->label('Participantes distintos')->numeric(),
                TextColumn::make('last_attempt_at')->label('Último intento')->dateTime('d/m/Y H:i', 'America/Costa_Rica')->sortable(),
            ]);
    }
}
