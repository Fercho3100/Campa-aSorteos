<?php

namespace App\Filament\Resources\Invoices\Tables;

use App\Enums\EntryResult;
use App\Enums\InvoiceStatus;
use App\Enums\OcrSuggestion;
use App\Filament\Resources\Invoices\Actions\ReviewInvoiceActions;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Entry;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['campaign', 'participant', 'entry.prize']))
            // Ganadoras primero (son las que bloquean la entrega de premios), luego las más antiguas.
            ->defaultSort(fn (Builder $query) => $query
                ->orderByDesc(Entry::query()
                    ->selectRaw('case when result = ? then 1 else 0 end', [EntryResult::Won->value])
                    ->whereColumn('entries.invoice_id', 'invoices.id')
                    ->limit(1))
                ->orderBy('invoices.created_at'))
            ->columns([
                TextColumn::make('created_at')->label('Recibida')->dateTime('d/m/Y H:i', 'America/Costa_Rica')->sortable(),
                TextColumn::make('invoice_number')->label('Número')->searchable()->fontFamily('mono'),
                TextColumn::make('participant.full_name')->label('Participante')->searchable(),
                TextColumn::make('campaign.name')->label('Campaña')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('entry.result')->label('Resultado')->badge(),
                TextColumn::make('entry.prize.name')->label('Premio')->placeholder('—'),
                TextColumn::make('amount')->label('Monto')->money('CRC')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ocr_suggestion')->label('Lectura')->badge()->placeholder('—')
                    ->tooltip('Sugerencia automática; la decisión es humana'),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')
                    ->options(InvoiceStatus::class)
                    ->default(InvoiceStatus::Pending->value),
                TernaryFilter::make('won')->label('Ganadora')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('entry', fn ($e) => $e->where('result', EntryResult::Won)),
                        false: fn (Builder $query) => $query->whereDoesntHave('entry', fn ($e) => $e->where('result', EntryResult::Won)),
                    ),
                SelectFilter::make('ocr_suggestion')->label('Lectura automática')->options(OcrSuggestion::class),
                SelectFilter::make('campaign_id')->label('Campaña')->relationship('campaign', 'name'),
            ])
            ->recordUrl(fn ($record) => InvoiceResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->label('Revisar'),
                ReviewInvoiceActions::approve(),
                ReviewInvoiceActions::reject(),
            ]);
    }
}
