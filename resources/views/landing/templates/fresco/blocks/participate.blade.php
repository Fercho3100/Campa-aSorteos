{{-- Formulario de participación: lo más importante de la página. En computadora lleva al lado una guía breve. --}}
@php($byCode = $campaign->activation_method === \App\Enums\ActivationMethod::PrintedCode)
<section id="participar" class="lp-participate fr-participate fr-wide">
    <div class="lp-card fr-form-card">
        @include('landing.partials.participate-form')
    </div>
    @if($campaign->isOpen())
    <aside class="fr-aside" aria-label="Antes de empezar">
        <div class="fr-aside-art" aria-hidden="true">
            @if($byCode)
                <svg viewBox="0 0 200 130" class="fr-art">
                    <rect x="22" y="18" width="156" height="96" rx="22" fill="currentColor" opacity=".14"/>
                    <rect x="38" y="34" width="124" height="64" rx="16" fill="#fff"/>
                    <rect x="52" y="58" width="96" height="16" rx="8" fill="currentColor" opacity=".22"/>
                    <circle cx="70" cy="66" r="3" fill="currentColor"/><circle cx="84" cy="66" r="3" fill="currentColor"/><circle cx="98" cy="66" r="3" fill="currentColor"/><circle cx="112" cy="66" r="3" fill="currentColor"/><circle cx="126" cy="66" r="3" fill="currentColor"/>
                    <circle cx="168" cy="22" r="14" fill="currentColor"/><path d="m161 22 5 5 9-10" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            @else
                <svg viewBox="0 0 200 130" class="fr-art">
                    <path d="M62 12h76v104l-9-6-10 6-9-6-10 6-9-6-10 6-9-6-10 6Z" fill="#fff" stroke="currentColor" stroke-opacity=".3" stroke-width="2"/>
                    <rect x="74" y="28" width="52" height="7" rx="3.5" fill="currentColor" opacity=".5"/>
                    <rect x="74" y="44" width="40" height="5" rx="2.5" fill="currentColor" opacity=".2"/><rect x="74" y="56" width="46" height="5" rx="2.5" fill="currentColor" opacity=".2"/><rect x="74" y="68" width="34" height="5" rx="2.5" fill="currentColor" opacity=".2"/>
                    <rect x="74" y="84" width="52" height="8" rx="4" fill="currentColor" opacity=".35"/>
                    <circle cx="150" cy="96" r="20" fill="currentColor"/><path d="M141 92h4l2-3h6l2 3h4v11h-18Z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/><circle cx="150" cy="97" r="3" fill="none" stroke="#fff" stroke-width="2"/>
                </svg>
            @endif
        </div>
        <h2 class="lp-h3">{{ $tx('aside_title', $byCode ? 'Tené tu empaque a mano' : 'Tené tu factura a mano', $data) }}</h2>
        <ul class="fr-checklist">
            @foreach($tx->lines('tips', [
                $byCode ? 'El código viene impreso dentro del empaque.' : 'Tomale una foto donde se lean el número, la fecha y el comercio.',
                'Te registrás una sola vez; después solo ingresás '.($byCode ? 'códigos' : 'facturas').'.',
                'El resultado se define al instante y te llega por correo.',
            ], $data) as $tip)
                <li>{{ $tip }}</li>
            @endforeach
        </ul>
        <p class="fr-aside-note">
            <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 3 5 6v5c0 4.5 3 8.3 7 10 4-1.7 7-5.5 7-10V6Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m9 12 2 2 4-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ $tx('privacy', 'Usamos tus datos para gestionar esta promoción. Solo te escribimos con novedades si lo autorizás.', $data) }}
        </p>
    </aside>
    @endif
</section>
