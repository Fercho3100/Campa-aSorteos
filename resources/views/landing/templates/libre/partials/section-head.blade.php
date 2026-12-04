{{-- Encabezado de sección de los bloques compartidos. Recibe $kicker, $title, $lead (opcionales) y $center. --}}
@if(filled($title ?? null) || filled($lead ?? null))
<div class="lp-section-head {{ ($center ?? false) ? 'lp-section-head-center' : '' }}">
    @if(filled($title ?? null))<h2 class="lp-h2">{{ $title }}</h2>@endif
    @if(filled($lead ?? null))<p class="lp-muted">{{ $lead }}</p>@endif
</div>
@endif
