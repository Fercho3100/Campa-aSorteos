@if(filled($title ?? null) || filled($lead ?? null))
<div class="ss-head {{ ($center ?? false) ? 'ss-head-center' : '' }}">
    @if(filled($kicker ?? null))<p class="ss-kicker">{{ $kicker }}</p>@endif
    @if(filled($title ?? null))<h2 class="lp-h2">{{ $title }}</h2>@endif
    @if(filled($lead ?? null))<p class="lp-muted ss-head-lead">{{ $lead }}</p>@endif
</div>
@endif
