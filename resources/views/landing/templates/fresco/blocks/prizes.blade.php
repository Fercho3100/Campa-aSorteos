@if($campaign->prizes->isNotEmpty())
<section class="lp-section fr-prizes-section fr-wide">
    <div class="fr-section-head">
        <p class="fr-eyebrow"><span class="fr-dot" aria-hidden="true"></span>{{ $tx('kicker', 'Premios', $data) }}</p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Premios' }}</h2>
        @if(!empty($data['text']))<p class="lp-muted fr-section-lead">{{ $data['text'] }}</p>@endif
    </div>
    @include('landing.partials.prize-grid')
</section>
@endif
