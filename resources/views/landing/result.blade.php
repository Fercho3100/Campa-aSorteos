@extends('landing.layout')

{{--
    El resultado YA está decidido y guardado en el servidor (Invariante 3). El juego
    solo lo presenta: recibe 'won' / 'lost' y anima hasta mostrar la tarjeta de resultado.
    Sin JavaScript se ve la tarjeta directamente.
--}}
@section('content')
    @if($preview ?? false)
        <p class="rounded-xl bg-amber-100 text-amber-900 text-sm p-3 text-center">
            Vista previa del juego «{{ $game }}» con resultado «{{ $entry->result === \App\Enums\EntryResult::Won ? 'ganó' : 'no ganó' }}». No es una participación real.
        </p>
    @endif

    @if($entry->result === \App\Enums\EntryResult::PendingDraw)
        @include('landing.partials.result-card')
    @else
        <div
            x-data="{{ $game }}({ result: @js($entry->result === \App\Enums\EntryResult::Won ? 'won' : 'lost'), key: @js(($preview ?? false) ? 'preview-'.uniqid() : 'game-'.$entry->id) })"
            class="game-pending space-y-4"
            :class="{ 'game-revealed': revealed }"
            data-game="{{ $game }}"
        >
            @include('landing.games.'.$game)

            <div class="game-result">
                @include('landing.partials.result-card')
            </div>
        </div>
    @endif
@endsection
