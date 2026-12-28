<?php

namespace App\Listeners;

use App\Events\InvoiceRejected;
use App\Mail\InvoiceRejectedMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

class SendInvoiceRejectedMail implements ShouldQueue
{
    public int $tries = 3;

    public function handle(InvoiceRejected $event): void
    {
        $invoice = $event->invoice->loadMissing('participant', 'campaign.brand', 'entry.award.prize');

        Mail::to($invoice->participant->email, $invoice->participant->full_name)->send(new InvoiceRejectedMail($invoice));
    }
}
