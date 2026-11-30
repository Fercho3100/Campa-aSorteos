<section class="game-stage">
    <h2 class="lp-h3" x-show="! revealed">¡Raspá y descubrí tu premio!</h2>
    <div class="raspadita" :class="{ 'is-revealed': revealed }">
        <div class="raspadita-prize" aria-hidden="true">
            <p class="lp-h3" x-text="won ? '🎁 ¡PREMIO!' : 'Seguí participando'"></p>
        </div>
        <canvas x-ref="canvas"
                aria-label="Tarjeta para raspar"
                @pointerdown.prevent="start($event)"
                @pointermove.prevent="scratch($event)"
                @pointerup.window="stop()"
                @pointercancel.window="stop()"></canvas>
    </div>
    <button type="button" class="lp-link lp-muted" x-show="! revealed" @click="finish()">Revelar sin raspar</button>
</section>
