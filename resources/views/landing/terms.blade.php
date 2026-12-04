@extends($tpl->layout())

@section('content')
    <article class="lp-card lp-prose">
        <h1 class="lp-h2">{{ $tx('terms_title') }}</h1>
        @if($terms)
            <p class="lp-muted">Versión {{ $terms->version }} · publicada {{ $terms->published_at->timezone($campaign->timezone)->isoFormat('D/MM/YYYY') }}</p>
            {!! $terms->body !!} {{-- HTML del RichEditor de Filament; solo lo editan usuarios del panel --}}
        @else
            <p>{{ $tx('terms_empty') }}</p>
        @endif
        <p><a href="{{ route('campaign.show', $campaign) }}" class="lp-link">{{ $tx('terms_back') }}</a></p>
    </article>
@endsection
