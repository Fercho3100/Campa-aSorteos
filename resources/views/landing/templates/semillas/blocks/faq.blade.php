@if(!empty($campaign->faq))
<section class="lp-section ss-faq-section">
    <div class="ss-head">
        <p class="ss-kicker">{{ $tx('kicker', 'Dudas', $data) }}</p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
        <p class="lp-muted ss-head-lead">{{ $tx('note', '¿Algo más? Revisá las', $data) }} <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('note_link', 'bases y condiciones', $data) }}</a>.</p>
    </div>
    @include('landing.partials.faq-list')
</section>
@endif
