@extends($tpl->layout())

{{-- Bloques de la landing en el orden que armó la marca (App\Landing\PageBlocks). --}}
@section('content')
    @if($previewBanner ?? false)
        <p class="lp-notice">Vista previa{{ ($previewTemplate ?? null) ? ' con la plantilla «'.$tpl->name.'»' : '' }}. Así se verá la landing; nada de lo que hagas aquí cuenta como participación.</p>
    @endif
    @foreach(\App\Landing\PageBlocks::for($campaign, $tpl) as $block)
        {{-- En el diseñador: marca invisible (no altera el diseño) con la sección del formulario que corresponde. --}}
        @if($designerEmbed ?? false)
            <template data-lp-block="{{ $block['source'] ?? '' }}" data-lp-type="{{ $block['type'] }}" data-lp-label="{{ \App\Landing\PageBlocks::LABELS[$block['type']] ?? $block['type'] }}"></template>
        @endif
        @php($sectionStyle = \App\Landing\SectionStyle::of($block['type'], $block['data']))
        @if($sectionStyle->isActive())
            {{-- Estilo elegido por la marca: envoltorio con fondo/espacio; la sección de adentro no cambia. --}}
            <div class="{{ $sectionStyle->classes() }}" style="{{ $sectionStyle->style() }}">
                @if($sectionStyle->backgroundImage())
                    <img src="{{ $sectionStyle->backgroundImage() }}" alt="" class="lp-styled-bg" loading="lazy">
                    <span class="lp-styled-shade" aria-hidden="true"></span>
                @endif
                @include($tpl->blockView($block['type']), ['data' => $block['data']])
            </div>
        @else
            @include($tpl->blockView($block['type']), ['data' => $block['data']])
        @endif
    @endforeach
@endsection
