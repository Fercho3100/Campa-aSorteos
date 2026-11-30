<section class="game-stage bg-white rounded-2xl p-6 shadow-sm text-center space-y-5" x-show="! revealed">
    <h2 class="text-xl font-bold">¡Girá la tómbola!</h2>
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
    <button type="button" class="btn" x-show="state === 'ready'" @click="play()">Girar</button>
    <p class="text-sm text-zinc-500" x-show="state !== 'ready'" aria-live="polite">Girando…</p>
</section>
