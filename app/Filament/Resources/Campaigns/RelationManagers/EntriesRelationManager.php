<?php

namespace App\Filament\Resources\Campaigns\RelationManagers;

use App\Enums\ActivationMethod;
use App\Enums\EntryResult;
use App\Enums\LossReason;
use App\Filament\Exports\EntryExporter;
use App\Models\Entry;
use Filament\Actions\ExportAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'entries';

    protected static ?string $title = 'Participaciones';

    protected static ?string $modelLabel = 'participación';

    protected static ?string $pluralModelLabel = 'participaciones';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['participant', 'code', 'invoice', 'prize']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('created_at')->label('Fecha')->dateTime('d/m/Y H:i:s', fn () => $this->getOwnerRecord()->timezone)->sortable(),
                TextColumn::make('participant.full_name')->label('Participante')->searchable(),
                TextColumn::make('activation_method')->label('Método')->badge()->color('gray'),
                TextColumn::make('source')->label('Código / factura')
                    ->state(fn (Entry $record) => $record->code?->code ?? $record->invoice?->invoice_number),
                TextColumn::make('result')->label('Resultado')->badge(),
                TextColumn::make('loss_reason')->label('Motivo')->placeholder('—')->toggleable(),
                TextColumn::make('prize.name')->label('Premio')->placeholder('—'),
                TextColumn::make('roll')->label('Roll / umbral')
                    ->state(fn (Entry $record) => $record->roll ? number_format($record->roll).' / '.number_format($record->roll_threshold) : null)
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('result')->label('Resultado')->options(EntryResult::class),
                SelectFilter::make('loss_reason')->label('Motivo')->options(LossReason::class),
                SelectFilter::make('activation_method')->label('Método')->options(ActivationMethod::class),
                ParticipantsRelationManager::dateFilter('created_at', 'Fecha'),
            ])
            ->headerActions([
                ExportAction::make()->label('Exportar')->exporter(EntryExporter::class),
            ]);
    }
}
