{{-- Formulario de participación: lo más importante. En computadora lleva al lado una guía breve. --}}
@php($byCode = $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
<section id="participar" class="lp-participate ss-participate">
    <div class="lp-card ss-form-card">
        @include('landing.partials.participate-form')
    </div>
    @if($campaign->isOpen())
    <aside class="ss-aside" aria-label="Antes de empezar">
        <svg class="ss-aside-peanut" viewBox="0 0 40 68" aria-hidden="true"><use href="#ss-peanut"/></svg>
        <h2 class="lp-h3">{{ $tx('aside_title', $byCode ? 'Tené tu empaque a mano' : 'Tené tu factura a mano', $data) }}</h2>
        <ul class="ss-checklist">
            @foreach($tx->lines('tips', [
                $byCode ? 'El código viene impreso en el empaque.' : 'Tomale una foto donde se lean el número, la fecha y el comercio.',
                'Te registrás una sola vez; después solo ingresás '.($byCode ? 'códigos' : 'facturas').'.',
                'El resultado se define al instante y te llega por correo.',
            ], $data) as $tip)
                <li>{{ $tip }}</li>
            @endforeach
        </ul>
        <p class="ss-aside-note">{{ $tx('privacy', 'Usamos tus datos para gestionar esta promoción. Solo te escribimos con novedades si lo autorizás.', $data) }}</p>
    </aside>
    @endif
</section>
