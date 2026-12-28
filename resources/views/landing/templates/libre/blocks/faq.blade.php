@if(!empty($campaign->faq))
<section class="lp-section">
    <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
    @include('landing.partials.faq-list')
</section>
@endif
