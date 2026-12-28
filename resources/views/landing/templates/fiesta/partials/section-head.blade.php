@if(filled($title ?? null) || filled($lead ?? null))
<header class="fi-head {{ ($center ?? false) ? 'lp-section-head-center' : '' }}">
    @if(filled($kicker ?? null))<span class="fi-sticker">{{ $kicker }}</span>@endif
    @if(filled($title ?? null))<h2 class="lp-h2">{{ $title }}</h2>@endif
    @if(filled($lead ?? null))<p class="fi-head-text">{{ $lead }}</p>@endif
</header>
@endif
