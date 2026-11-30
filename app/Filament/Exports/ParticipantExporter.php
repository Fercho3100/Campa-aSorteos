<?php

namespace App\Filament\Exports;

use App\Models\Participant;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/** Participantes con sus consentimientos (bases ≠ publicidad, Invariante 5). */
class ParticipantExporter extends Exporter
{
    protected static ?string $model = Participant::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('full_name')->label('Nombre'),
            ExportColumn::make('id_type')->label('Tipo de identificación'),
            ExportColumn::make('id_number')->label('Identificación'),
            ExportColumn::make('email')->label('Correo'),
            ExportColumn::make('phone')->label('Teléfono'),
            ExportColumn::make('birthdate')->label('Nacimiento'),
            ExportColumn::make('province')->label('Provincia'),
            ExportColumn::make('acceptedTerms.version')->label('Versión de bases aceptada'),
            ExportColumn::make('accepted_terms_at')->label('Aceptó bases (UTC)'),
            ExportColumn::make('marketing_opt_in')->label('Acepta publicidad')->formatStateUsing(fn ($state) => $state ? 'Sí' : 'No'),
            ExportColumn::make('marketing_opt_in_at')->label('Aceptó publicidad (UTC)'),
            ExportColumn::make('entries_count')->label('Participaciones')->counts('entries'),
            ExportColumn::make('answers')->label('Respuestas')->formatStateUsing(fn ($state, Participant $record) => $record->answers ? json_encode($record->answers, JSON_UNESCAPED_UNICODE) : null),
            ExportColumn::make('created_at')->label('Registro (UTC)'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'La exportación de participantes terminó: '.Number::format($export->successful_rows).' filas.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.Number::format($failed).' filas fallaron.';
        }

        return $body;
    }
}
