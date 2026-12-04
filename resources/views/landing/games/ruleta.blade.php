@php($sectors = 8)
@php($size = 360 / $sectors)
<section class="game-stage">
    <h2 class="lp-h3" x-show="! revealed">{{ $tx('game_wheel_title') }}</h2>
    <div class="ruleta" aria-hidden="true">
        <div class="ruleta-pointer"></div>
        {{-- Sectores 0 y 4 = premio (color de marca); el resto = otra vez. Debe coincidir con isWinSector() en games.js. --}}
        <div class="ruleta-wheel"
             :class="{ 'is-spinning': state === 'playing' }"
             :style="`transform: rotate(${rotation}deg)`"
             @transitionend.self="spun()">
            {{-- El fondo va en un hijo: :style (rotación) reemplaza el style estático del contenedor. --}}
            <div class="ruleta-face" style="background: conic-gradient(@for($i = 0; $i < $sectors; $i++){{ $i % 4 === 0 ? 'var(--brand)' : ($i % 2 === 0 ? '#f4f4f5' : '#ffffff') }} {{ $i * $size }}deg {{ ($i + 1) * $size }}deg{{ $i < $sectors - 1 ? ',' : '' }} @endfor)"></div>
            @for($i = 0; $i < $sectors; $i++)
                {{-- UN solo atributo style: si hay dos, el navegador descarta el segundo (la rotación). --}}
                <span class="ruleta-label"
                      data-sector="{{ $i }}"
                      style="color: {{ $i % 4 === 0 ? 'var(--lp-on-primary, #fff)' : '#3f3f46' }}; transform: rotate({{ $i * $size + $size / 2 }}deg) translateY(-92px)">{{ $i % 4 === 0 ? $tx('game_wheel_win') : $tx('game_wheel_lose') }}</span>
            @endfor
        </div>
        <div class="ruleta-hub"></div>
    </div>
    <button type="button" class="lp-btn lp-btn-block" x-show="state === 'ready'" @click="play()">{{ $tx('game_spin') }}</button>
    <p class="lp-muted" x-show="state === 'playing'" aria-live="polite">{{ $tx('game_spinning') }}</p>
</section>
