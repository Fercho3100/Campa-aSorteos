<section class="lp-section">
    <h2 class="lp-h2">{{ $data['title'] ?? '¿Cómo participar?' }}</h2>
    <ol class="lp-steps">
        @foreach(($data['steps'] ?? []) as $step)
            <li class="lp-step"><span class="lp-step-num">{{ $loop->iteration }}</span><span>{{ is_array($step) ? ($step['text'] ?? '') : $step }}</span></li>
        @endforeach
    </ol>
</section>
