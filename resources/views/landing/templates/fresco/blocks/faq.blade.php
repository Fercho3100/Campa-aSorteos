@if(!empty($campaign->faq))
<section class="lp-section fr-faq-section fr-wide">
    <div class="fr-section-head">
        <p class="fr-eyebrow"><span class="fr-dot" aria-hidden="true"></span>Dudas</p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
        <p class="lp-muted fr-section-lead">¿Algo más? Revisá las <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">bases y condiciones</a>.</p>
    </div>
    @include('landing.partials.faq-list')
</section>
@endif
