{{-- Portada: texto + composición visual (imagen en forma orgánica o, sin imagen, una tarjeta de raspadita ilustrada). --}}
@php($image = $data['image'] ?? ($campaign->branding['hero_image'] ?? null))
@php($topPrize = $campaign->prizes->sortBy('total_quantity')->first())
@php($totalPrizes = $campaign->prizes->sum('total_quantity'))
<section class="lp-hero fr-hero {{ $image ? 'fr-hero--image' : '' }}">
    <div class="fr-hero-copy">
        <p class="fr-eyebrow"><span class="fr-dot" aria-hidden="true"></span>{{ $tx('eyebrow', 'Promoción {marca}', $data) }}</p>
        <h1 class="lp-h1">{{ $data['title'] ?? $campaign->name }}</h1>
        @if(!empty($data['subtitle']))<p class="lp-lead">{{ $data['subtitle'] }}</p>@endif
        <div class="fr-hero-actions">
            <a href="#participar" class="lp-btn fr-btn-hero">
                {{ $tx('button', '¡Quiero participar!', $data) }}
                <svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M10 4v12m0 0 5-5m-5 5-5-5"/></svg>
            </a>
            @include('landing.partials.dates')
        </div>
    </div>

    <div class="fr-hero-visual" aria-hidden="true">
        <span class="fr-orb"></span>
        @if($image)
            <img src="{{ \App\Landing\Media::url($image) }}" alt="" class="lp-hero-img fr-hero-img">
        @else
            <div class="fr-ticket">
                <p class="fr-ticket-kicker">{{ $tx('tagline', 'Raspá y ganá', $data) }}</p>
                <div class="fr-ticket-scratch">
                    <span class="fr-ticket-prize">{{ $tx('badge', '🎁 ¡Premio!', $data) }}</span>
                    <span class="fr-ticket-foil"></span>
                </div>
                <p class="fr-ticket-foot">{{ $tx('badge_sub', 'Resultado al instante', $data) }}</p>
            </div>
        @endif
        @if($topPrize)
            <div class="fr-chip fr-chip-a">
                <span class="fr-chip-icon">★</span>
                <span><small>{{ $tx('top_prize', 'Premio mayor', $data) }}</small>{{ $topPrize->name }}</span>
            </div>
        @endif
        @if($totalPrizes > 0)
            <div class="fr-chip fr-chip-b">
                <strong>{{ number_format($totalPrizes, 0, ',', '.') }}</strong>
                <span>{{ $totalPrizes === 1 ? $tx('prize_one') : $tx('prize_many') }}</span>
            </div>
        @endif
    </div>
</section>
