<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Filament\Resources\Invoices\Actions\ReviewInvoiceActions;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ViewRecord;

class ViewInvoice extends ViewRecord
{
    protected static string $resource = InvoiceResource::class;

    public function getTitle(): string
    {
        return 'Factura '.$this->record->invoice_number;
    }

    protected function getHeaderActions(): array
    {
        return [
            ReviewInvoiceActions::approve()->after(fn () => $this->refreshFormData(['status'])),
            ReviewInvoiceActions::reject()->after(fn () => $this->refreshFormData(['status'])),
        ];
    }
}
