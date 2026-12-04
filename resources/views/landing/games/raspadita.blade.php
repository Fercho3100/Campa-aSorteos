<section class="game-stage">
    <h2 class="lp-h3" x-show="! revealed">{{ $tx('game_scratch_title') }}</h2>
    <div class="raspadita" :class="{ 'is-revealed': revealed }">
        <div class="raspadita-prize" aria-hidden="true">
            <p class="lp-h3" x-text="won ? {{ \Illuminate\Support\Js::from($tx('game_scratch_win')) }} : {{ \Illuminate\Support\Js::from($tx('game_scratch_lose')) }}"></p>
        </div>
        <canvas x-ref="canvas"
                aria-label="Tarjeta para raspar"
                @pointerdown.prevent="start($event)"
                @pointermove.prevent="scratch($event)"
                @pointerup.window="stop()"
                @pointercancel.window="stop()"></canvas>
    </div>
    <button type="button" class="lp-link lp-muted" x-show="! revealed" @click="finish()">{{ $tx('game_reveal') }}</button>
</section>
