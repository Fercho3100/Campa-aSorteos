<?php

namespace App\Filament\Resources\Awards\Pages;

use App\Filament\Exports\AwardExporter;
use App\Filament\Resources\Awards\AwardResource;
use Filament\Actions\ExportAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListAwards extends ListRecords
{
    protected static string $resource = AwardResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->label('Exportar ganadores')
                ->exporter(AwardExporter::class)
                // La exportación corre en la cola, fuera del panel: el filtro de marca va explícito
                // (no depender del scope global de tenancy). Ver BrandIsolationTest.
                ->modifyQueryUsing(fn (Builder $query) => $query->whereHas(
                    'campaign',
                    fn (Builder $campaign) => $campaign->where('brand_id', Filament::getTenant()->getKey()),
                )),
        ];
    }
}
