<?php

namespace App\Listeners;

use App\Events\PrizeWon;
use App\Mail\PrizeWonMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Mail;

/** En cola: el PDF y el envío no deben demorar la respuesta al participante. */
class SendPrizeWonMail implements ShouldQueue
{
    public int $tries = 3;

    public function handle(PrizeWon $event): void
    {
        $award = $event->award->loadMissing('participant', 'prize', 'campaign.brand', 'entry.invoice');

        Mail::to($award->participant->email, $award->participant->full_name)->send(new PrizeWonMail($award));
    }
}
