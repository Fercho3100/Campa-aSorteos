<section class="fi-section fi-wide fi-how">
    <header class="fi-head">
        <span class="fi-sticker">{{ $tx('kicker', 'Cómo participar', $data) }}</span>
        <h2 class="lp-h2">{{ $data['title'] ?? '¿Cómo participar?' }}</h2>
    </header>
    <ol class="lp-steps fi-steps">
        @foreach(($data['steps'] ?? []) as $step)
            <li class="lp-step fi-step">
                <span class="lp-step-num" aria-hidden="true">{{ $loop->iteration }}</span>
                <span class="fi-step-text"><span class="fi-visually-hidden">Paso {{ $loop->iteration }}: </span>{{ is_array($step) ? ($step['text'] ?? '') : $step }}</span>
            </li>
        @endforeach
    </ol>
</section>
