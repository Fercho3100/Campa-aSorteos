{{-- Sección con columnas (común a todas las plantillas). Los datos llegan validados por App\Landing\ColumnsSection. --}}
@php($section = \App\Landing\ColumnsSection::make($data))
<section class="{{ $section->classes() }}" style="{{ $section->style() }}">
    @if($section->backgroundImage())
        <img src="{{ $section->backgroundImage() }}" alt="" class="lp-cols-bg" loading="lazy">
    @endif
    <div class="lp-cols-inner">
        <div class="lp-cols-grid">
            @foreach($section->columns() as $column)
                <div class="lp-cols-col">
                    @foreach($column['elements'] as $el)
                        @php($cls = 'lp-el lp-el-'.$el['type'].($el['align'] ? ' lp-el-align-'.$el['align'] : '').($el['hide'] ? ' lp-hide-'.$el['hide'] : ''))
                        @switch($el['type'])
                            @case('heading')
                                <{{ $el['tag'] }} class="{{ $cls }} lp-el-size-{{ $el['size'] }}">{{ $el['text'] }}</{{ $el['tag'] }}>
                                @break
                            @case('text')
                                <p class="{{ $cls }} lp-el-size-{{ $el['size'] }}">{!! nl2br(e($el['body'])) !!}</p>
                                @break
                            @case('button')
                                <div class="{{ $cls }}">
                                    <a href="{{ $el['href'] === 'bases' ? route('campaign.terms', $campaign) : $el['href'] }}"
                                       class="lp-btn {{ ['primary' => '', 'secondary' => 'lp-btn-secondary', 'outline' => 'lp-btn-outline'][$el['style']] }} {{ $el['block'] ? 'lp-btn-block' : '' }}"
                                       @if($el['external']) target="_blank" rel="noopener noreferrer" @endif>{{ $el['label'] }}</a>
                                </div>
                                @break
                            @case('image')
                                <img src="{{ $el['src'] }}" alt="{{ $el['alt'] }}" class="{{ $cls }} {{ $el['rounded'] ? 'lp-el-rounded' : '' }}" loading="lazy">
                                @break
                            @case('video')
                                <div class="{{ $cls }}">
                                    <iframe src="{{ $el['src'] }}" title="Video" loading="lazy"
                                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
                                </div>
                                @break
                            @case('icon')
                                <div class="{{ $cls }} lp-el-size-{{ $el['size'] }}" aria-hidden="true">{{ $el['icon'] }}</div>
                                @break
                            @case('spacer')
                                <div class="{{ $cls }} lp-el-size-{{ $el['size'] }}" aria-hidden="true"></div>
                                @break
                        @endswitch
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>
