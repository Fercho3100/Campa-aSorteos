{{-- Pasos con numerales romanos. --}}
@php($roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'])
<section class="lp-section pm-section pm-how">
    <header class="pm-head">
        <p class="pm-eyebrow"><span>{{ $tx('kicker', 'Cómo participar', $data) }}</span></p>
        <h2 class="lp-h2">{{ $data['title'] ?? '¿Cómo participar?' }}</h2>
    </header>
    <ol class="lp-steps pm-steps">
        @foreach(($data['steps'] ?? []) as $step)
            <li class="lp-step pm-step">
                <span class="lp-step-num pm-numeral" aria-hidden="true">{{ $roman[$loop->index] ?? $loop->iteration }}</span>
                <span class="pm-step-text"><span class="pm-sr">Paso {{ $loop->iteration }}: </span>{{ is_array($step) ? ($step['text'] ?? '') : $step }}</span>
            </li>
        @endforeach
    </ol>
</section>
