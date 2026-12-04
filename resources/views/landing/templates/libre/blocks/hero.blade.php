<section class="lp-hero">
    @php($image = $data['image'] ?? ($campaign->branding['hero_image'] ?? null))
    @if($image)
        <img src="{{ \App\Landing\Media::url($image) }}" alt="" class="lp-hero-img">
    @endif
    <h1 class="lp-h1">{{ $data['title'] ?? $campaign->name }}</h1>
    @if(!empty($data['subtitle']))<p class="lp-lead">{{ $data['subtitle'] }}</p>@endif
    @if($campaign->prizes->isNotEmpty())
        @php($top = $campaign->prizes->sortBy('total_quantity')->first())
        <p class="lp-hero-prizes">🎁 {{ number_format($campaign->prizes->sum('total_quantity'), 0, ',', '.') }} premios · Premio mayor: <strong>{{ $top->name }}</strong></p>
    @endif
    @include('landing.partials.dates')
    <a href="#participar" class="lp-btn">{{ filled($data['button'] ?? null) ? $data['button'] : '¡Quiero participar!' }}</a>
</section>
