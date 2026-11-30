{{-- Resultado ya decidido en el servidor (Invariante 3). --}}
<section class="bg-white rounded-2xl p-6 shadow-sm text-center space-y-4" role="status">
    @switch($entry->result)
        @case(\App\Enums\EntryResult::Won)
            <p class="text-4xl" aria-hidden="true">🎉</p>
            <h1 class="text-2xl font-bold text-brand" data-result-heading tabindex="-1">¡Ganaste {{ $entry->award?->prize?->name }}!</h1>
            <p>Tu comprobante:</p>
            <p class="text-2xl font-mono tracking-widest bg-zinc-100 rounded-xl py-3">{{ $entry->award?->voucher_code }}</p>
            @if($entry->invoice)
                <p class="text-sm text-zinc-600">Tu premio queda sujeto a la revisión de la factura. Te avisaremos por correo.</p>
            @else
                <p class="text-sm text-zinc-600">También te lo enviamos por correo.</p>
            @endif
            @if($campaign->claim_instructions)
                <div class="text-left text-sm text-zinc-700">{!! nl2br(e($campaign->claim_instructions)) !!}</div>
            @endif
            @break
        @case(\App\Enums\EntryResult::PendingDraw)
            <h1 class="text-2xl font-bold" data-result-heading tabindex="-1">¡Tu participación quedó registrada!</h1>
            <p>El sorteo se realizará el {{ $campaign->draw_at?->timezone($campaign->timezone)->isoFormat('D [de] MMMM [a las] h:mm a') }}.</p>
            @break
        @default
            <h1 class="text-2xl font-bold" data-result-heading tabindex="-1">Esta vez no ganaste</h1>
            <p>Seguí participando con otra compra.</p>
    @endswitch

    @unless($preview ?? false)
        <a href="{{ route('campaign.show', $campaign) }}#participar" class="btn inline-block">Participar de nuevo</a>
    @endunless
</section>
