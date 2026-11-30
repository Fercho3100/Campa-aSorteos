{{-- Resultado ya decidido en el servidor (Invariante 3). --}}
<section class="lp-card lp-result-card" role="status">
    @switch($entry->result)
        @case(\App\Enums\EntryResult::Won)
            <p class="lp-result-emoji" aria-hidden="true">🎉</p>
            <h1 class="lp-h2" data-result-heading tabindex="-1">¡Ganaste {{ $entry->award?->prize?->name }}!</h1>
            <p>Tu comprobante:</p>
            <p class="lp-voucher">{{ $entry->award?->voucher_code }}</p>
            @if($entry->invoice)
                <p class="lp-muted">Tu premio queda sujeto a la revisión de la factura. Te avisaremos por correo.</p>
            @else
                <p class="lp-muted">También te lo enviamos por correo.</p>
            @endif
            @if($campaign->claim_instructions)
                <div class="lp-muted" style="text-align:left">{!! nl2br(e($campaign->claim_instructions)) !!}</div>
            @endif
            @break
        @case(\App\Enums\EntryResult::PendingDraw)
            <h1 class="lp-h2" data-result-heading tabindex="-1">¡Tu participación quedó registrada!</h1>
            <p>El sorteo se realizará el {{ $campaign->draw_at?->timezone($campaign->timezone)->isoFormat('D [de] MMMM [a las] h:mm a') }}.</p>
            @break
        @default
            <h1 class="lp-h2" data-result-heading tabindex="-1">Esta vez no ganaste</h1>
            <p>Seguí participando con otra compra.</p>
    @endswitch

    @unless($preview ?? false)
        <a href="{{ route('campaign.show', $campaign) }}#participar" class="lp-btn">Participar de nuevo</a>
    @endunless
</section>
