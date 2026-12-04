{{-- Pasos sobre la franja amarilla con textura (como la sección "Calidad y trazabilidad" del sitio). --}}
<section class="lp-section ss-steps-section ss-bleed ss-band">
    <div class="ss-band-inner">
        <div class="ss-head ss-head-center">
            <p class="ss-kicker">{{ $tx('kicker', 'Paso a paso', $data) }}</p>
            <h2 class="lp-h2">{{ $data['title'] ?? '¿Cómo participar?' }}</h2>
        </div>
        <ol class="lp-steps ss-steps">
            @foreach(($data['steps'] ?? []) as $step)
                <li class="lp-step"><span class="lp-step-num">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><span class="ss-step-text">{{ is_array($step) ? ($step['text'] ?? '') : $step }}</span></li>
            @endforeach
        </ol>
    </div>
</section>
