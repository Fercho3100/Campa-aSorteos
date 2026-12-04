<?php

namespace App\Filament\Exports;

use App\Models\Award;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Number;

/** Ganadores: comprobante, premio, datos de contacto y estado de entrega. */
class AwardExporter extends Exporter
{
    protected static ?string $model = Award::class;

    public static function getColumns(): array
    {
        $label = fn ($state) => $state instanceof HasLabel ? $state->getLabel() : $state;

        return [
            ExportColumn::make('voucher_code')->label('Comprobante'),
            ExportColumn::make('campaign.name')->label('Campaña'),
            ExportColumn::make('prize.name')->label('Premio'),
            ExportColumn::make('participant.full_name')->label('Ganador'),
            ExportColumn::make('participant.id_type')->label('Tipo de identificación'),
            ExportColumn::make('participant.id_number')->label('Identificación'),
            ExportColumn::make('participant.email')->label('Correo'),
            ExportColumn::make('participant.phone')->label('Teléfono'),
            ExportColumn::make('participant.province')->label('Provincia'),
            ExportColumn::make('entry.activation_method')->label('Método')->formatStateUsing($label),
            ExportColumn::make('entry.code.code')->label('Código'),
            ExportColumn::make('entry.invoice.invoice_number')->label('Factura'),
            ExportColumn::make('entry.invoice.status')->label('Estado de la factura')->formatStateUsing($label),
            ExportColumn::make('status')->label('Estado')->formatStateUsing($label),
            ExportColumn::make('created_at')->label('Ganado (UTC)'),
            ExportColumn::make('claim_deadline')->label('Reclamar antes de (UTC)'),
            ExportColumn::make('validated_at')->label('Validado (UTC)'),
            ExportColumn::make('delivered_at')->label('Entregado (UTC)'),
            ExportColumn::make('handler.name')->label('Gestionado por'),
            ExportColumn::make('notes')->label('Notas'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'La exportación de ganadores terminó: '.Number::format($export->successful_rows).' filas.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failed).' filas fallaron.';
        }

        return $body;
    }
}
