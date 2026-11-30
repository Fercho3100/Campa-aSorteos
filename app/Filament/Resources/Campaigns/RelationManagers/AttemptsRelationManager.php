<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Enums\ActivationMethod;
use App\Enums\AttemptOutcome;
use App\Filament\Exports\RedemptionAttemptExporter;
use Filament\Actions\ExportAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Bitácora de todos los intentos de activación (Invariante 4: solo lectura). */
class AttemptsRelationManager extends RelationManager
{
    protected static string $relationship = 'attempts';

    protected static ?string $title = 'Bitácora';

    protected static ?string $modelLabel = 'intento';

    protected static ?string $pluralModelLabel = 'intentos';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('participant'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s', fn () => $this->getOwnerRecord()->timezone)->sortable(),
                TextColumn::make('outcome')->label('Resultado')->badge(),
                TextColumn::make('input')->label('Digitado')->fontFamily('mono')->searchable(),
                TextColumn::make('participant.full_name')->label('Participante')->placeholder('—'),
                TextColumn::make('ip')->label('IP')->fontFamily('mono')->searchable(),
                TextColumn::make('method')->label('Método')->badge()->color('gray')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('outcome')->label('Resultado')->options(AttemptOutcome::class)->multiple(),
                Filter::make('failed')->label('Solo fallidos')
                    ->query(fn (Builder $query) => $query->where('outcome', '!=', AttemptOutcome::Accepted)),
                SelectFilter::make('method')->label('Método')->options(ActivationMethod::class),
                ParticipantsRelationManager::dateFilter('created_at', 'Fecha'),
            ])
            ->headerActions([
                ExportAction::make()->label('Exportar')->exporter(RedemptionAttemptExporter::class),
            ]);
    }
}
