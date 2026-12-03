<section class="lp-section lp-text ss-text">
    <svg class="ss-text-leaf" viewBox="0 0 60 40" aria-hidden="true"><use href="#ss-leaf"/></svg>
    @if(!empty($data['title']))<h2 class="lp-h2">{{ $data['title'] }}</h2>@endif
    @if(!empty($data['body']))<p>{!! nl2br(e($data['body'])) !!}</p>@endif
</section>
