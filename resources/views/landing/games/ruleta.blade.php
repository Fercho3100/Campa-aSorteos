@php($sectors = 8)
@php($size = 360 / $sectors)
<section class="game-stage bg-white rounded-2xl p-6 shadow-sm text-center space-y-5">
    <h2 class="text-xl font-bold" x-show="! revealed">¡Girá la ruleta!</h2>
    <div class="ruleta" aria-hidden="true">
        <div class="ruleta-pointer"></div>
        {{-- Sectores pares = premio (color de marca), impares = seguí intentando. Debe coincidir con games.js. --}}
        <div class="ruleta-wheel"
             :class="{ 'is-spinning': state === 'playing' }"
             :style="`transform: rotate(${rotation}deg)`"
             @transitionend.self="spun()">
            {{-- El fondo va en un hijo: :style (rotación) reemplaza el style estático del contenedor. --}}
            <div class="ruleta-face" style="background: conic-gradient(@for($i = 0; $i < $sectors; $i++){{ $i % 2 === 0 ? 'var(--brand)' : '#ffffff' }} {{ $i * $size }}deg {{ ($i + 1) * $size }}deg{{ $i < $sectors - 1 ? ',' : '' }} @endfor)"></div>
            @for($i = 0; $i < $sectors; $i++)
                <span class="ruleta-label {{ $i % 2 === 0 ? 'text-white' : 'text-zinc-700' }}"
                      data-sector="{{ $i }}"
                      style="transform: rotate({{ $i * $size + $size / 2 }}deg) translateY(-92px)">{{ $i % 2 === 0 ? '🎁 Premio' : 'Otra vez' }}</span>
            @endfor
        </div>
        <div class="ruleta-hub"></div>
    </div>
    <button type="button" class="btn" x-show="state === 'ready'" @click="play()">Girar</button>
    <p class="text-sm text-zinc-500" x-show="state === 'playing'" aria-live="polite">Girando…</p>
</section>
