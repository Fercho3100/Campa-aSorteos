@if(!empty($campaign->faq))
<section class="fi-section fi-wide fi-faq">
    <header class="fi-head">
        <span class="fi-sticker">{{ $tx('kicker', '¿Dudas?', $data) }}</span>
        <h2 class="lp-h2">{{ $data['title'] ?? 'Preguntas frecuentes' }}</h2>
    </header>
    @include('landing.partials.faq-list')
</section>
@endif
