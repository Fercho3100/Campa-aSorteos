{{-- Galería de fotos (compartida por todas las plantillas). Carrusel sin JS: desplazamiento con "snap". --}}
@php($gallery = \App\Landing\ExtraBlocks::gallery($data))
@if($gallery['items'])
<section class="lp-section lp-gallery-section {{ $tpl->sectionClass }}">
    @include($tpl->partialView('section-head'), ['kicker' => $tx('kicker', 'Galería', $data), 'title' => $data['title'] ?? null, 'lead' => $data['text'] ?? null])
    <div @class(['lp-gallery', 'lp-gallery-carousel' => $gallery['layout'] === 'carousel', 'lp-gallery-grid' => $gallery['layout'] === 'grid'])
         style="--gallery-cols: {{ $gallery['columns'] }}; --gallery-ratio: {{ $gallery['ratio'] ?? 'auto' }}"
         @if($gallery['layout'] === 'carousel') role="region" aria-label="{{ $data['title'] ?? 'Galería de fotos' }} (deslizá para ver más)" tabindex="0" @endif>
        @foreach($gallery['items'] as $item)
            <figure class="lp-gallery-item">
                <img src="{{ $item['src'] }}" alt="{{ $item['alt'] }}" loading="lazy">
                @if($item['caption'])<figcaption>{{ $item['caption'] }}</figcaption>@endif
            </figure>
        @endforeach
    </div>
</section>
@endif
