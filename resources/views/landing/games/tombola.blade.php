<section class="game-stage" x-show="! revealed">
    <h2 class="lp-h3">{{ $tx('game_tombola_title') }}</h2>
    <div class="tombola" :class="{ 'is-spinning': state === 'playing' }" aria-hidden="true">
        <div class="tombola-drum">
            @foreach([[30, 40], [80, 25], [115, 60], [45, 95], [95, 100], [60, 60], [120, 115], [30, 120]] as [$x, $y])
                <span style="left: {{ $x }}px; top: {{ $y }}px"></span>
            @endforeach
        </div>
        <div class="tombola-stand"></div>
        <template x-if="state === 'ball'">
            <div class="tombola-ball" :class="{ 'is-lost': ! won }" x-text="won ? '★' : '✕'"></div>
        </template>
    </div>
    <button type="button" class="lp-btn lp-btn-block" x-show="state === 'ready'" @click="play()">{{ $tx('game_spin') }}</button>
    <p class="lp-muted" x-show="state !== 'ready'" aria-live="polite">{{ $tx('game_spinning') }}</p>
</section>
