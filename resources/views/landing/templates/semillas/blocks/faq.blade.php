@if(!empty($campaign->faq))
<section class="lp-section ss-faq-section">
    <div class="ss-head">
        <p class="ss-kicker">Dudas</p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
        <p class="lp-muted ss-head-lead">¿Algo más? Revisá las <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">bases y condiciones</a>.</p>
    </div>
    @include('landing.partials.faq-list')
</section>
@endif
