<?php

namespace App\Filament\Exports;

use App\Models\RedemptionAttempt;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Number;

/** Bitácora de intentos de activación (válidos y fallidos). */
class RedemptionAttemptExporter extends Exporter
{
    protected static ?string $model = RedemptionAttempt::class;

    public static function getColumns(): array
    {
        $label = fn ($state) => $state instanceof HasLabel ? $state->getLabel() : $state;

        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('created_at')->label('Fecha (UTC)'),
            ExportColumn::make('method')->label('Método')->formatStateUsing($label),
            ExportColumn::make('input')->label('Código / factura digitado'),
            ExportColumn::make('outcome')->label('Resultado')->formatStateUsing($label),
            ExportColumn::make('participant.full_name')->label('Participante'),
            ExportColumn::make('participant.id_number')->label('Identificación'),
            ExportColumn::make('ip')->label('IP'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'La exportación de la bitácora terminó: '.Number::format($export->successful_rows).' filas.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failed).' filas fallaron.';
        }

        return $body;
    }
}
