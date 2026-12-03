{{-- Formulario de participación: lo más importante. En computadora lleva al lado una guía breve. --}}
@php($byCode = $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
<section id="participar" class="lp-participate ss-participate">
    <div class="lp-card ss-form-card">
        @include('landing.partials.participate-form')
    </div>
    @if($campaign->isOpen())
    <aside class="ss-aside" aria-label="Antes de empezar">
        <svg class="ss-aside-peanut" viewBox="0 0 40 68" aria-hidden="true"><use href="#ss-peanut"/></svg>
        <h2 class="lp-h3">{{ $byCode ? 'Tené tu empaque a mano' : 'Tené tu factura a mano' }}</h2>
        <ul class="ss-checklist">
            @if($byCode)
                <li>El código viene impreso en el empaque.</li>
            @else
                <li>Tomale una foto donde se lean el número, la fecha y el comercio.</li>
            @endif
            <li>Te registrás una sola vez; después solo ingresás {{ $byCode ? 'códigos' : 'facturas' }}.</li>
            <li>El resultado se define al instante y te llega por correo.</li>
        </ul>
        <p class="ss-aside-note">Usamos tus datos para gestionar esta promoción. Solo te escribimos con novedades si lo autorizás.</p>
    </aside>
    @endif
</section>
