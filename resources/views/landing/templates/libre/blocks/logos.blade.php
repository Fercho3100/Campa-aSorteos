{{-- Logos: comercios participantes, aliados o patrocinadores (compartido por todas las plantillas). --}}
@php($logos = \App\Landing\ExtraBlocks::logos($data))
@if($logos['items'])
<section class="lp-section lp-logos-section {{ $tpl->sectionClass }}">
    @include($tpl->partialView('section-head'), ['kicker' => $tx('kicker', 'Dónde comprar', $data), 'title' => $data['title'] ?? null, 'lead' => $data['text'] ?? null, 'center' => true])
    <ul @class(['lp-logos', 'lp-logos-gray' => $logos['grayscale']]) style="--logo-h: {{ $logos['size'] }}">
        @foreach($logos['items'] as $logo)
            <li class="lp-logo-item">
                @if($logo['url'])<a href="{{ $logo['url'] }}" target="_blank" rel="noopener" class="lp-logo-link">@endif
                    @if($logo['src'])
                        <img src="{{ $logo['src'] }}" alt="{{ $logo['name'] }}">
                    @else
                        <span class="lp-logo-name">{{ $logo['name'] }}</span>
                    @endif
                    @if($logo['url'])<span class="lp-sr-only">(se abre en otra pestaña)</span>@endif
                @if($logo['url'])</a>@endif
            </li>
        @endforeach
    </ul>
</section>
@endif
