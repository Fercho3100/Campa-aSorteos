@extends($tpl->layout())

@section('content')
    <article class="lp-card lp-prose">
        <h1 class="lp-h2">Bases y condiciones</h1>
        @if($terms)
            <p class="lp-muted">Versión {{ $terms->version }} · publicada {{ $terms->published_at->timezone($campaign->timezone)->isoFormat('D/MM/YYYY') }}</p>
            {!! $terms->body !!} {{-- HTML del RichEditor de Filament; solo lo editan usuarios del panel --}}
        @else
            <p>Las bases aún no han sido publicadas.</p>
        @endif
        <p><a href="{{ route('campaign.show', $campaign) }}" class="lp-link">← Volver a la promoción</a></p>
    </article>
@endsection
