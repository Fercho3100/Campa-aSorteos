{{-- Formulario de participación. En computadora lo acompaña un resumen de la promoción. --}}
@php($pmTotal = $campaign->prizes->sum('total_quantity'))
<section id="participar" class="pm-participate">
    <aside class="pm-participate-aside">
        <p class="pm-eyebrow pm-eyebrow--left"><span>Tu participación</span></p>
        <p class="pm-aside-title">{{ $campaign->name }}</p>
        <dl class="pm-facts">
            <div>
                <dt>Vigencia</dt>
                <dd>@include('landing.partials.dates')</dd>
            </div>
            @if($pmTotal > 0)
                <div>
                    <dt>Premios</dt>
                    <dd>{{ number_format($pmTotal, 0, ',', '.') }} en total</dd>
                </div>
            @endif
        </dl>
        <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link pm-aside-link">Leer bases y condiciones</a>
    </aside>
    <div class="lp-card lp-participate pm-form-card">
        @include('landing.partials.participate-form')
    </div>
</section>
