{{-- Portada a todo el ancho: título enorme, CTA gordo y stickers con los premios. --}}
@php($image = $data['image'] ?? ($campaign->branding['hero_image'] ?? null))
@php($totalPrizes = (int) $campaign->prizes->sum('total_quantity'))
@php($topPrize = $campaign->prizes->sortBy('total_quantity')->first())
<section class="fi-hero fi-bleed {{ $image ? 'has-image' : 'no-image' }}">
    <div class="fi-confetti" aria-hidden="true"></div>
    <div class="fi-wrap fi-hero-grid">
        <div class="fi-hero-copy">
            <p class="fi-kicker"><span class="fi-kicker-dot" aria-hidden="true"></span>{{ $tx('eyebrow', 'Promo {marca}', $data) }}</p>
            <h1 class="lp-h1 fi-hero-title">{{ $data['title'] ?? $campaign->name }}</h1>
            @if(!empty($data['subtitle']))<p class="lp-lead fi-hero-lead">{{ $data['subtitle'] }}</p>@endif
            <div class="fi-hero-actions">
                <a href="#participar" class="lp-btn fi-btn-hero">
                    {{ $tx('button', '¡Quiero participar!', $data) }}
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                </a>
                @include('landing.partials.dates')
            </div>
        </div>

        <div class="fi-hero-art">
            @if($image)
                <div class="fi-hero-photo"><img src="{{ \App\Landing\Media::url($image) }}" alt=""></div>
            @endif
            @if($totalPrizes > 0)
                <div class="fi-burst">
                    <span class="fi-burst-inner">
                        <strong>{{ number_format($totalPrizes, 0, ',', '.') }}</strong>
                        <span>{{ $totalPrizes === 1 ? $tx('prize_one') : $tx('prize_many') }}</span>
                    </span>
                </div>
            @endif
            @if($topPrize)
                <div class="fi-ticket">
                    <span class="fi-ticket-tag">{{ $tx('top_prize', 'Premio mayor', $data) }}</span>
                    <span class="fi-ticket-name">{{ $topPrize->name }}</span>
                    @if($topPrize->description)<span class="fi-ticket-desc">{{ $topPrize->description }}</span>@endif
                </div>
            @endif
        </div>
    </div>
</section>
