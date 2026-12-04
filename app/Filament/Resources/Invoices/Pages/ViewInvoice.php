<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Actions\Invoices\AnalyzeInvoice;
use App\Actions\Invoices\FillInvoiceFromOcr;
use App\Contracts\InvoiceOcr;
use App\Filament\Resources\Invoices\Actions\ReviewInvoiceActions;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    /** Lo llama el wire:poll de la sección de lectura mientras el OCR está en cola. */
    public function refreshOcr(): void
    {
        $this->record->refresh();
    }

    public function getTitle(): string
    {
        return 'Factura '.$this->record->invoice_number;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ocrFill')
                ->label('Completar con lo leído')
                ->icon('heroicon-o-pencil-square')
                ->color('gray')
                ->visible(fn () => FillInvoiceFromOcr::fillable($this->record) !== [])
                ->authorize('update', $this->record)
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Se completan solo los campos que la persona dejó vacíos: '
                    .implode(', ', array_map(fn ($f) => ['amount' => 'monto', 'purchase_date' => 'fecha', 'store_name' => 'comercio'][$f], array_keys(FillInvoiceFromOcr::fillable($this->record)))).'.')
                ->action(function (FillInvoiceFromOcr $fill) {
                    $fill->handle($this->record, auth()->user());
                    $this->record->refresh();
                    Notification::make()->success()->title('Campos completados con la lectura automática')->send();
                }),
            Action::make('ocrRetry')
                ->label('Volver a leer')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->visible(fn () => app(InvoiceOcr::class)->enabled())
                ->authorize('update', $this->record)
                ->action(function (AnalyzeInvoice $analyze) {
                    $analyze->handle($this->record);
                    $this->record->refresh();
                    Notification::make()->success()->title('Factura leída de nuevo')->send();
                }),
            ReviewInvoiceActions::approve()->after(fn () => $this->refreshFormData(['status'])),
            ReviewInvoiceActions::reject()->after(fn () => $this->refreshFormData(['status'])),
        ];
    }
}
