{{-- Resultado ya decidido en el servidor (Invariante 3). --}}
<section class="lp-card lp-result-card" role="status">
    @switch($entry->result)
        @case(\App\Enums\EntryResult::Won)
            @php($voucher = (string) $entry->award?->voucher_code)
            <p class="lp-result-emoji" aria-hidden="true">🎉</p>
            <h1 class="lp-h2" data-result-heading tabindex="-1">¡Ganaste!</h1>
            <p class="lp-lead lp-result-prize">Tu premio: <strong>{{ $entry->award?->prize?->name }}</strong></p>
            <p class="lp-result-label">Tu comprobante</p>
            {{-- Agrupado para leerlo y dictarlo fácil (P XXX XXX XXX); se copia sin espacios. --}}
            <p class="lp-voucher" aria-label="Comprobante {{ implode(' ', str_split($voucher)) }}">{{ trim(substr($voucher, 0, 1).' '.implode(' ', str_split(substr($voucher, 1), 3))) }}</p>
            <div x-data="{ copied: false }" class="lp-voucher-actions">
                <button type="button" class="lp-btn lp-btn-secondary lp-btn-small" x-show="navigator.clipboard" x-cloak
                        @click="navigator.clipboard.writeText(@js($voucher)).then(() => { copied = true; setTimeout(() => copied = false, 2500) })">
                    <span x-text="copied ? '¡Copiado!' : 'Copiar comprobante'">Copiar comprobante</span>
                </button>
                <p class="lp-hint">Guardá una captura de esta pantalla. @unless($preview ?? false) También te lo enviamos por correo. @endunless</p>
            </div>
            @if($entry->invoice)
                <p class="lp-muted">Tu premio queda sujeto a la revisión de la factura. Te avisaremos por correo.</p>
            @endif
            @if($campaign->claim_instructions)
                <div class="lp-muted lp-result-claim"><strong>Cómo reclamarlo:</strong> {!! nl2br(e($campaign->claim_instructions)) !!}</div>
            @endif
            @break
        @case(\App\Enums\EntryResult::PendingDraw)
            <h1 class="lp-h2" data-result-heading tabindex="-1">¡Tu participación quedó registrada!</h1>
            <p>El sorteo se realizará el {{ $campaign->draw_at?->timezone($campaign->timezone)->isoFormat('D [de] MMMM [a las] h:mm a') }}.</p>
            @break
        @default
            <p class="lp-result-emoji lp-result-emoji-lost" aria-hidden="true">🍀</p>
            <h1 class="lp-h2" data-result-heading tabindex="-1">Esta vez no ganaste</h1>
            <p>Seguí participando con otra compra.</p>
    @endswitch

    @unless($preview ?? false)
        <a href="{{ route('campaign.show', $campaign) }}#participar" class="lp-btn">Participar de nuevo</a>
    @endunless
</section>
