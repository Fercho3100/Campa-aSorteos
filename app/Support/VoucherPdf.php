<?php

namespace App\Support;

use App\Enums\InvoiceStatus;
use App\Models\Award;
use Barryvdh\DomPDF\Facade\Pdf;

/** Comprobante de premio en PDF (adjunto del correo y descarga desde el panel). */
final class VoucherPdf
{
    public static function render(Award $award): string
    {
        $award->loadMissing('participant', 'prize', 'campaign.brand', 'entry.invoice');

        return Pdf::loadView('pdf.voucher', [
            'award' => $award,
            'campaign' => $award->campaign,
            'pendingInvoice' => $award->entry?->invoice && $award->entry->invoice->status !== InvoiceStatus::Approved,
        ])->setPaper('a5')->output();
    }

    public static function filename(Award $award): string
    {
        return "comprobante-{$award->voucher_code}.pdf";
    }
}
