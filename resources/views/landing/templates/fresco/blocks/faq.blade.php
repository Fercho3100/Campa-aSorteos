@if(!empty($campaign->faq))
<section class="lp-section fr-faq-section fr-wide">
    <div class="fr-section-head">
        <p class="fr-eyebrow"><span class="fr-dot" aria-hidden="true"></span>{{ $tx('kicker', 'Dudas', $data) }}</p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
        <p class="lp-muted fr-section-lead">{{ $tx('note', '¿Algo más? Revisá las', $data) }} <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('note_link', 'bases y condiciones', $data) }}</a>.</p>
    </div>
    @include('landing.partials.faq-list')
</section>
@endif
