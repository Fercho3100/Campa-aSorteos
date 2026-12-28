@if($campaign->prizes->isNotEmpty())
<section id="premios" class="lp-section ss-prizes-section">
    <div class="ss-head ss-head-center">
        <p class="ss-kicker">{{ $tx('kicker', 'Premios', $data) }}</p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Premios' }}</h2>
        @if(!empty($data['text']))<p class="lp-muted ss-head-lead">{{ $data['text'] }}</p>@endif
    </div>
    @include('landing.partials.prize-grid')
</section>
@endif
