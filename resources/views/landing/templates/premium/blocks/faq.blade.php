@if(!empty($campaign->faq))
<section class="lp-section pm-section pm-faq">
    <header class="pm-head pm-head--side">
        <p class="pm-eyebrow"><span>Dudas</span></p>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
    </header>
    @include('landing.partials.faq-list')
</section>
@endif
