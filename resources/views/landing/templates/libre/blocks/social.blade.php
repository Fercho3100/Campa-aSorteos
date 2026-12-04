{{-- Redes sociales (compartido por todas las plantillas). --}}
@php($social = \App\Landing\ExtraBlocks::social($data))
@if($social['items'])
<section class="lp-section lp-social-section {{ $tpl->sectionClass }}">
    @include($tpl->partialView('section-head'), ['kicker' => $tx('kicker', 'Redes', $data), 'title' => $data['title'] ?? null, 'lead' => $data['text'] ?? null, 'center' => true])
    <ul class="lp-social lp-social-{{ $social['style'] }}">
        @foreach($social['items'] as $link)
            <li>
                <a href="{{ $link['url'] }}" target="_blank" rel="noopener" class="lp-social-link lp-social-{{ $link['network'] }}"
                   @if($social['style'] === 'icons') aria-label="{{ $link['label'] }} (se abre en otra pestaña)" title="{{ $link['label'] }}" @endif>
                    @include('landing.partials.social-icon', ['network' => $link['network']])
                    @if($social['style'] === 'buttons')<span>{{ $link['label'] }}</span><span class="lp-sr-only">(se abre en otra pestaña)</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
</section>
@endif
