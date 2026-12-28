@if($campaign->prizes->isNotEmpty())
<section class="lp-section">
    <h2 class="lp-h2">{{ $data['title'] ?? 'Premios' }}</h2>
    @if(!empty($data['text']))<p class="lp-muted">{{ $data['text'] }}</p>@endif
    @include('landing.partials.prize-grid')
</section>
@endif
