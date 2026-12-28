{{-- El formulario es lo más importante: banda propia, tarjeta limpia y ayudas a un lado. --}}
@php($byCode = $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
<section id="participar" class="lp-participate fi-participate fi-bleed">
    <div class="fi-wrap fi-participate-grid">
        <div class="fi-participate-aside">
            <span class="fi-sticker fi-sticker-alt">{{ empty($participant) ? $tx('kicker', 'Paso 1 de 2', $data) : $tx('kicker_after', 'Paso 2 de 2', $data) }}</span>
            <p class="fi-participate-title">{{ empty($participant) ? $tx('aside_title', '¡Tu turno de ganar!', $data) : $tx('aside_title_after', $byCode ? '¡Ingresá tu código!' : '¡Subí tu factura!', $data) }}</p>
            <ul class="fi-checklist">
                @foreach($tx->lines('tips', [
                    ...(empty($participant) ? ['Tené a mano tu cédula o DIMEX.', 'Te registrás una sola vez.'] : []),
                    $byCode ? 'El código viene impreso dentro del empaque.' : 'Tomale una foto clara a la factura.',
                    'Sabés al instante si ganaste.',
                ], $data) as $tip)
                    <li>{{ $tip }}</li>
                @endforeach
            </ul>
            @php($topPrize = $campaign->prizes->sortBy('total_quantity')->first())
            @if($topPrize)
                <div class="fi-ticket fi-aside-ticket" aria-hidden="true">
                    <span class="fi-ticket-tag">{{ $tx('top_prize', 'Premio mayor', $data) }}</span>
                    <span class="fi-ticket-name">{{ $topPrize->name }}</span>
                    @if($topPrize->description)<span class="fi-ticket-desc">{{ $topPrize->description }}</span>@endif
                </div>
            @endif
        </div>
        <div class="lp-card fi-form-card">
            @include('landing.partials.participate-form')
        </div>
    </div>
</section>
