<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
    {{-- partials.head imprime los tokens con {{ }} y las comillas de las fuentes llegan como &#039; (CSS inválido).
         Se repiten sin escapar: Theme::cssVariables() solo produce valores validados (hex y listas cerradas de config). --}}
    <style>:root { {!! $theme->cssVariables() !!} }</style>
</head>
<body class="lp lp-fiesta">
    <a href="#participar" class="lp-skip">Ir al formulario</a>
    <header class="lp-header fi-header">
        <div class="fi-wrap fi-header-inner">
            <a href="{{ route('campaign.show', $campaign) }}" class="fi-brand">
                @if(!empty($campaign->branding['logo']))
                    <img src="{{ Storage::disk('public')->url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
                @else
                    <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
                @endif
            </a>
            <a href="{{ route('campaign.show', $campaign) }}#participar" class="fi-header-cta">Participá</a>
        </div>
    </header>
    <main class="fi-main">
        @yield('content')
    </main>
    <footer class="lp-footer fi-footer">
        <div class="fi-wrap fi-footer-inner">
            <p class="fi-footer-brand">{{ $campaign->brand?->name }}</p>
            <nav class="fi-footer-links" aria-label="Enlaces legales">
                <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">Bases y condiciones</a>
                <a href="{{ route('campaign.show', $campaign) }}#participar" class="lp-link">Participar</a>
            </nav>
            <p class="fi-footer-note">{{ $campaign->name }} · Promoción válida en Costa Rica. Consultá las bases para ver la mecánica completa.</p>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
