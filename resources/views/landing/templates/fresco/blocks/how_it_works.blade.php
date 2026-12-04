<section class="lp-section fr-steps-section fr-wide">
    <div class="fr-section-head">
        <p class="fr-eyebrow"><span class="fr-dot" aria-hidden="true"></span>{{ $tx('kicker', 'Paso a paso', $data) }}</p>
        <h2 class="lp-h2">{{ $data['title'] ?? '¿Cómo participar?' }}</h2>
    </div>
    <ol class="lp-steps fr-steps">
        @foreach(($data['steps'] ?? []) as $step)
            <li class="lp-step"><span class="lp-step-num">{{ $loop->iteration }}</span><span class="fr-step-text">{{ is_array($step) ? ($step['text'] ?? '') : $step }}</span></li>
        @endforeach
    </ol>
</section>
