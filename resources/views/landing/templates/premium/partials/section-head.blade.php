@if(filled($title ?? null) || filled($lead ?? null))
<header class="pm-head">
    @if(filled($kicker ?? null))<p class="pm-eyebrow"><span>{{ $kicker }}</span></p>@endif
    @if(filled($title ?? null))<h2 class="lp-h2">{{ $title }}</h2>@endif
    @if(filled($lead ?? null))<p class="lp-muted pm-head-text">{{ $lead }}</p>@endif
</header>
@endif
