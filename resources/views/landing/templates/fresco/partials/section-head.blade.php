@if(filled($title ?? null) || filled($lead ?? null))
<div class="fr-section-head {{ ($center ?? false) ? 'lp-section-head-center' : '' }}">
    @if(filled($kicker ?? null))<p class="fr-eyebrow"><span class="fr-dot" aria-hidden="true"></span>{{ $kicker }}</p>@endif
    @if(filled($title ?? null))<h2 class="lp-h2">{{ $title }}</h2>@endif
    @if(filled($lead ?? null))<p class="lp-muted fr-section-lead">{{ $lead }}</p>@endif
</div>
@endif
