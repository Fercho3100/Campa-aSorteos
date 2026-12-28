<?php

namespace App\Jobs;

use App\Actions\Invoices\AnalyzeInvoice;
use App\Models\Invoice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** OCR en segundo plano: la persona no espera la lectura para ver su resultado. */
class AnalyzeInvoiceJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public readonly int $invoiceId) {}

    public function handle(AnalyzeInvoice $analyze): void
    {
        if ($invoice = Invoice::withoutGlobalScopes()->find($this->invoiceId)) {
            $analyze->handle($invoice);
        }
    }
}
