@extends($tpl->layout())

{{-- Bloques de la landing en el orden que armó la marca (App\Landing\PageBlocks). --}}
@section('content')
    @if($previewBanner ?? false)
        <p class="lp-notice">Vista previa{{ ($previewTemplate ?? null) ? ' con la plantilla «'.$tpl->name.'»' : '' }}. Así se verá la landing; nada de lo que hagas aquí cuenta como participación.</p>
    @endif
    @foreach(\App\Landing\PageBlocks::for($campaign, $tpl) as $block)
        @include($tpl->blockView($block['type']), ['data' => $block['data']])
    @endforeach
@endsection
