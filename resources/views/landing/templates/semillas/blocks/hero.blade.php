{{-- Portada a todo el ancho sobre el verde de la marca: texto + tarro de maní ilustrado (o la imagen de la campaña). --}}
@php($image = $data['image'] ?? ($campaign->branding['hero_image'] ?? null))
@php($topPrize = $campaign->prizes->sortBy('total_quantity')->first())
@php($totalPrizes = $campaign->prizes->sum('total_quantity'))
<section class="lp-hero ss-hero ss-bleed {{ $image ? 'ss-hero--image' : '' }}">
    <div class="ss-hero-inner">
        <div class="ss-hero-copy">
            <p class="ss-eyebrow">{{ $tx('eyebrow', 'Promoción {marca}', $data) }}</p>
            <h1 class="lp-h1">{{ $data['title'] ?? $campaign->name }}</h1>
            <svg class="ss-swoosh" viewBox="0 0 240 18" preserveAspectRatio="none" aria-hidden="true"><path d="M4 13C60 3 150 2 236 9" fill="none" stroke="currentColor" stroke-width="6" stroke-linecap="round"/></svg>
            @if(!empty($data['subtitle']))<p class="lp-lead">{{ $data['subtitle'] }}</p>@endif
            <div class="ss-hero-actions">
                <a href="#participar" class="lp-btn ss-btn-light">
                    {{ $tx('button', '¡Quiero participar!', $data) }}
                    <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" d="M10 4v12m0 0 5-5m-5 5-5-5"/></svg>
                </a>
                <a href="{{ route('campaign.terms', $campaign) }}" class="lp-btn ss-btn-ghost">{{ $tx('terms_button', 'Ver bases', $data) }}</a>
            </div>
            <div class="ss-hero-dates">@include('landing.partials.dates')</div>
        </div>

        <div class="ss-hero-visual" aria-hidden="true">
            <span class="ss-sun"></span>
            @if($image)
                <img src="{{ \App\Landing\Media::url($image) }}" alt="" class="lp-hero-img ss-hero-img">
            @else
                <svg class="ss-jar" viewBox="0 0 260 320">
                    {{-- Tapa flotando --}}
                    <g class="ss-jar-lid"><ellipse cx="132" cy="34" rx="78" ry="20" fill="#eef3ef"/><rect x="54" y="20" width="156" height="16" rx="8" fill="#ffffff"/><ellipse cx="132" cy="22" rx="78" ry="14" fill="#ffffff"/></g>
                    {{-- Tarro --}}
                    <rect x="46" y="82" width="172" height="220" rx="38" fill="#ffffff" fill-opacity=".55"/>
                    <rect x="56" y="70" width="152" height="24" rx="10" fill="#ffffff" fill-opacity=".8"/>
                    <g>
                        <circle cx="84" cy="122" r="11" fill="#d9a25f"/><circle cx="108" cy="112" r="9" fill="#b5401f"/><circle cx="130" cy="124" r="10" fill="#e3b06f"/><circle cx="156" cy="114" r="9" fill="#2563eb"/><circle cx="178" cy="124" r="11" fill="#d9a25f"/>
                        <circle cx="96" cy="140" r="9" fill="#f59e0b"/><circle cx="142" cy="144" r="9" fill="#7c2d12"/><circle cx="166" cy="140" r="8" fill="#dc2626"/><circle cx="120" cy="146" r="8" fill="#16a34a"/><circle cx="190" cy="146" r="8" fill="#b5401f"/>
                        <circle cx="76" cy="150" r="8" fill="#7c2d12"/>
                    </g>
                    {{-- Etiqueta --}}
                    <rect x="56" y="162" width="152" height="112" rx="18" fill="#ffffff"/>
                    <rect x="56" y="232" width="152" height="42" rx="0" fill="#c8102e"/>
                    <path d="M56 232h152v24c0 10-8 18-18 18H74c-10 0-18-8-18-18Z" fill="#c8102e"/>
                    <text x="132" y="200" text-anchor="middle" class="ss-jar-brand">{{ $tx('badge', '¡Premios!', $data) }}</text>
                    <text x="132" y="222" text-anchor="middle" class="ss-jar-sub">{{ $tx('badge_sub', 'en cada bocadito', $data) }}</text>
                    <text x="132" y="259" text-anchor="middle" class="ss-jar-label">{{ $tx('tagline', 'Raspá · Girá · Ganá', $data) }}</text>
                    <rect x="46" y="82" width="172" height="220" rx="38" fill="none" stroke="#ffffff" stroke-opacity=".9" stroke-width="3"/>
                    <path d="M70 100v180" stroke="#ffffff" stroke-opacity=".6" stroke-width="8" stroke-linecap="round"/>
                </svg>
            @endif
            <svg class="ss-float ss-float-1" viewBox="0 0 40 68"><use href="#ss-peanut"/></svg>
            <svg class="ss-float ss-float-2" viewBox="0 0 40 68"><use href="#ss-peanut"/></svg>
            <svg class="ss-float ss-float-3" viewBox="0 0 60 40"><use href="#ss-leaf"/></svg>
            @if($topPrize)
                <div class="ss-chip ss-chip-a">
                    <span class="ss-chip-icon">★</span>
                    <span><small>{{ $tx('top_prize', 'Premio mayor', $data) }}</small>{{ $topPrize->name }}</span>
                </div>
            @endif
            @if($totalPrizes > 0)
                <div class="ss-chip ss-chip-b">
                    <strong>{{ number_format($totalPrizes, 0, ',', '.') }}</strong>
                    <span>{{ $totalPrizes === 1 ? $tx('prize_one') : $tx('prize_many') }}</span>
                </div>
            @endif
        </div>
    </div>
    <svg class="ss-hero-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path class="ss-wave-gold" d="M0 30c140 30 300 44 470 30S800 10 980 22s320 46 460 30v38H0Z"/>
        <path class="ss-wave-bg" d="M0 52c160 26 320 34 490 22s330-36 500-26 300 34 450 24v18H0Z"/>
    </svg>
</section>
