<?php

namespace App\Filament\Resources\Awards\Tables;

use App\Actions\Awards\DeliverAward;
use App\Actions\Awards\ValidateAward;
use App\Enums\AwardStatus;
use App\Enums\InvoiceStatus;
use App\Models\Award;
use App\Support\VoucherPdf;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

class AwardsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['campaign', 'participant', 'prize', 'entry.invoice']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('voucher_code')->label('Comprobante')->searchable()->copyable()->fontFamily('mono'),
                TextColumn::make('participant.full_name')->label('Ganador')->searchable()
                    ->description(fn (Award $record) => $record->participant?->id_number),
                TextColumn::make('prize.name')->label('Premio'),
                TextColumn::make('campaign.name')->label('Campaña')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('entry.invoice.status')->label('Factura')->badge()->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('claim_deadline')->label('Reclamar antes de')->date('d/m/Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Ganado')->dateTime('d/m/Y H:i', 'America/Costa_Rica')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('delivered_at')->label('Entregado')->dateTime('d/m/Y H:i', 'America/Costa_Rica')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(AwardStatus::class),
                SelectFilter::make('campaign_id')->label('Campaña')->relationship('campaign', 'name'),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('PDF')
                    ->icon('heroicon-o-document-arrow-down')
                    ->color('gray')
                    ->authorize('view')
                    ->action(fn (Award $record) => response()->streamDownload(
                        fn () => print (VoucherPdf::render($record)),
                        VoucherPdf::filename($record),
                        ['Content-Type' => 'application/pdf'],
                    )),
                Action::make('validate')
                    ->label('Validar')
                    ->icon('heroicon-o-identification')
                    ->color('info')
                    ->visible(fn (Award $record) => $record->status === AwardStatus::PendingValidation)
                    ->authorize('update')
                    ->requiresConfirmation()
                    ->modalDescription('Confirmá que verificaste la identidad del ganador y el comprobante.')
                    ->action(fn (Award $record, Action $action, ValidateAward $validate) => self::run($action, fn () => $validate->handle($record, auth()->user()), 'Comprobante validado')),
                Action::make('deliver')
                    ->label('Entregar')
                    ->icon('heroicon-o-truck')
                    ->color('success')
                    ->visible(fn (Award $record) => $record->status === AwardStatus::Validated)
                    // Se muestra deshabilitada con la razón; la regla real está en DeliverAward.
                    ->disabled(fn (Award $record) => $record->entry?->invoice && $record->entry->invoice->status !== InvoiceStatus::Approved)
                    ->tooltip(fn (Award $record) => $record->entry?->invoice && $record->entry->invoice->status !== InvoiceStatus::Approved
                        ? 'La factura todavía no está aprobada' : null)
                    ->authorize('update')
                    ->schema([Textarea::make('notes')->label('Notas de entrega (opcional)')->rows(2)])
                    ->action(fn (Award $record, array $data, Action $action, DeliverAward $deliver) => self::run($action, fn () => $deliver->handle($record, auth()->user(), $data['notes'] ?? null), 'Premio entregado')),
            ]);
    }

    private static function run(Action $action, callable $fn, string $ok): void
    {
        try {
            $fn();
        } catch (InvalidArgumentException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            $action->halt();

            return;
        }

        Notification::make()->success()->title($ok)->send();
    }
}
