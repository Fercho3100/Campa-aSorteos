<?php

namespace App\Filament\Exports;

use App\Models\Entry;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Number;

/** Participaciones, incluyendo los datos de auditoría (roll, umbral, motivo). */
class EntryExporter extends Exporter
{
    protected static ?string $model = Entry::class;

    public static function getColumns(): array
    {
        $label = fn ($state) => $state instanceof HasLabel ? $state->getLabel() : $state;

        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('created_at')->label('Fecha (UTC)'),
            ExportColumn::make('participant.full_name')->label('Participante'),
            ExportColumn::make('participant.id_number')->label('Identificación'),
            ExportColumn::make('activation_method')->label('Método')->formatStateUsing($label),
            ExportColumn::make('code.code')->label('Código'),
            ExportColumn::make('invoice.invoice_number')->label('Factura'),
            ExportColumn::make('invoice.status')->label('Estado de la factura')->formatStateUsing($label),
            ExportColumn::make('result')->label('Resultado')->formatStateUsing($label),
            ExportColumn::make('loss_reason')->label('Motivo')->formatStateUsing($label),
            ExportColumn::make('prize.name')->label('Premio'),
            ExportColumn::make('award.voucher_code')->label('Comprobante'),
            ExportColumn::make('roll')->label('Roll'),
            ExportColumn::make('roll_threshold')->label('Umbral'),
            ExportColumn::make('winning_moment_id')->label('Momento ganador'),
            ExportColumn::make('answers')->label('Respuestas')->formatStateUsing(fn ($state, Entry $record) => $record->answers ? json_encode($record->answers, JSON_UNESCAPED_UNICODE) : null),
            ExportColumn::make('ip')->label('IP'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'La exportación de participaciones terminó: '.Number::format($export->successful_rows).' filas.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failed).' filas fallaron.';
        }

        return $body;
    }
}
