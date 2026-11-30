{{-- El formulario es lo más importante: banda propia, tarjeta limpia y ayudas a un lado. --}}
@php($byCode = $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
<section id="participar" class="lp-participate fi-participate fi-bleed">
    <div class="fi-wrap fi-participate-grid">
        <div class="fi-participate-aside">
            <span class="fi-sticker fi-sticker-alt">{{ empty($participant) ? 'Paso 1 de 2' : 'Paso 2 de 2' }}</span>
            <p class="fi-participate-title">{{ empty($participant) ? '¡Tu turno de ganar!' : ($byCode ? '¡Ingresá tu código!' : '¡Subí tu factura!') }}</p>
            <ul class="fi-checklist">
                @if(empty($participant))
                    <li>Tené a mano tu cédula o DIMEX.</li>
                    <li>Te registrás una sola vez.</li>
                @endif
                @if($byCode)
                    <li>El código viene impreso dentro del empaque.</li>
                @else
                    <li>Tomale una foto clara a la factura.</li>
                @endif
                <li>Sabés al instante si ganaste.</li>
            </ul>
            @php($topPrize = $campaign->prizes->sortBy('total_quantity')->first())
            @if($topPrize)
                <div class="fi-ticket fi-aside-ticket" aria-hidden="true">
                    <span class="fi-ticket-tag">Premio mayor</span>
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
