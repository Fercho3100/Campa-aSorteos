<section class="lp-section lp-text pm-section pm-text">
    @if(!empty($data['title']))
        <header class="pm-head"><h2 class="lp-h2">{{ $data['title'] }}</h2></header>
    @endif
    @if(!empty($data['body']))<p>{!! nl2br(e($data['body'])) !!}</p>@endif
</section>
