<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->invoice->campaign->brand->name),
            subject: "Tu factura no fue aprobada · {$this->invoice->campaign->name}",
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invoice-rejected', with: [
            'invoice' => $this->invoice,
            'campaign' => $this->invoice->campaign,
            'award' => $this->invoice->entry?->award,
            'url' => route('campaign.show', $this->invoice->campaign),
        ]);
    }
}
