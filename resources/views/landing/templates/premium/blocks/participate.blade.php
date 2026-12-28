{{-- Formulario de participación. En computadora lo acompaña un resumen de la promoción. --}}
@php($pmTotal = $campaign->prizes->sum('total_quantity'))
<section id="participar" class="pm-participate">
    <aside class="pm-participate-aside">
        <p class="pm-eyebrow pm-eyebrow--left"><span>{{ $tx('kicker', 'Tu participación', $data) }}</span></p>
        <p class="pm-aside-title">{{ $campaign->name }}</p>
        <dl class="pm-facts">
            <div>
                <dt>{{ $tx('dates_label') }}</dt>
                <dd>@include('landing.partials.dates')</dd>
            </div>
            @if($pmTotal > 0)
                <div>
                    <dt>{{ $tx('prizes_label') }}</dt>
                    <dd>{{ number_format($pmTotal, 0, ',', '.') }} {{ $tx('total_suffix') }}</dd>
                </div>
            @endif
        </dl>
        <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link pm-aside-link">{{ $tx('terms_link', 'Leer bases y condiciones', $data) }}</a>
    </aside>
    <div class="lp-card lp-participate pm-form-card">
        @include('landing.partials.participate-form')
    </div>
</section>
