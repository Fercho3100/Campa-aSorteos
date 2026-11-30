@extends('landing.layout')

@section('content')
    <article class="bg-white rounded-2xl p-6 shadow-sm prose max-w-none">
        <h1>Bases y condiciones</h1>
        @if($terms)
            <p class="text-sm text-zinc-500">Versión {{ $terms->version }} · publicada {{ $terms->published_at->timezone($campaign->timezone)->isoFormat('D/MM/YYYY') }}</p>
            {!! $terms->body !!} {{-- HTML del RichEditor de Filament; solo lo editan usuarios del panel --}}
        @else
            <p>Las bases aún no han sido publicadas.</p>
        @endif
    </article>
@endsection
