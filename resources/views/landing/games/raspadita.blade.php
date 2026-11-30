<section class="game-stage bg-white rounded-2xl p-6 shadow-sm text-center space-y-4">
    <h2 class="text-xl font-bold" x-show="! revealed">¡Raspá y descubrí tu premio!</h2>
    <div class="raspadita" :class="{ 'is-revealed': revealed }">
        <div class="raspadita-prize" aria-hidden="true">
            <p class="text-2xl font-extrabold" x-text="won ? '🎁 ¡PREMIO!' : 'Seguí participando'"></p>
        </div>
        <canvas x-ref="canvas"
                aria-label="Tarjeta para raspar"
                @pointerdown.prevent="start($event)"
                @pointermove.prevent="scratch($event)"
                @pointerup.window="stop()"
                @pointercancel.window="stop()"></canvas>
    </div>
    <button type="button" class="text-sm underline text-zinc-600" x-show="! revealed" @click="finish()">Revelar sin raspar</button>
</section>
