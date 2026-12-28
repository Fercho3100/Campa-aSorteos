<?php

namespace App\Filament\Resources\Invoices\Actions;

use App\Actions\Participation\ReviewInvoice;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use InvalidArgumentException;

/** Aprobar / Rechazar, compartidas por la tabla y la vista. Toda la regla está en ReviewInvoice. */
final class ReviewInvoiceActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Aprobar')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Invoice $record) => $record->status === InvoiceStatus::Pending)
            ->authorize('update')
            ->requiresConfirmation()
            ->modalHeading('Aprobar factura')
            ->modalDescription(fn (Invoice $record) => $record->entry?->award
                ? 'Esta factura ganó un premio. Al aprobarla, el premio se podrá entregar.'
                : 'La participación queda confirmada.')
            ->action(function (Invoice $record, Action $action, ReviewInvoice $review) {
                self::run($action, fn () => $review->approve($record, auth()->user()), 'Factura aprobada');
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Rechazar')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Invoice $record) => $record->status === InvoiceStatus::Pending)
            ->authorize('update')
            ->modalHeading('Rechazar factura')
            ->modalDescription(fn (Invoice $record) => $record->entry?->award
                ? 'Esta factura ganó un premio: se anula la participación y el premio vuelve al inventario.'
                : 'Se anula la participación.')
            ->schema([
                Textarea::make('reason')->label('Motivo del rechazo')->required()->maxLength(255)->rows(3),
            ])
            ->modalSubmitActionLabel('Rechazar')
            ->action(function (Invoice $record, array $data, Action $action, ReviewInvoice $review) {
                self::run($action, fn () => $review->reject($record, auth()->user(), $data['reason']), 'Factura rechazada');
            });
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
