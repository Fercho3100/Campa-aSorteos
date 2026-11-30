<?php

namespace App\Mail;

use App\Enums\InvoiceStatus;
use App\Models\Award;
use App\Support\VoucherPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PrizeWonMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Award $award) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), $this->award->campaign->brand->name),
            subject: "¡Ganaste {$this->award->prize->name}! · {$this->award->campaign->name}",
        );
    }

    public function content(): Content
    {
        $invoice = $this->award->entry?->invoice;

        return new Content(markdown: 'mail.prize-won', with: [
            'award' => $this->award,
            'campaign' => $this->award->campaign,
            'pendingInvoice' => $invoice && $invoice->status !== InvoiceStatus::Approved,
            'url' => route('campaign.show', $this->award->campaign),
        ]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => VoucherPdf::render($this->award), VoucherPdf::filename($this->award))
                ->withMime('application/pdf'),
        ];
    }
}
