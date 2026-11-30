<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
</head>
<body class="lp lp-fresco">
    <a href="#participar" class="lp-skip">Ir al formulario</a>

    {{-- Fondo: "cielo" degradado con formas orgánicas (solo decoración). --}}
    <div class="fr-sky" aria-hidden="true">
        <span class="fr-blob fr-blob-1"></span>
        <span class="fr-blob fr-blob-2"></span>
        <span class="fr-blob fr-blob-3"></span>
    </div>

    <header class="lp-header fr-header">
        <div class="lp-container lp-header-inner">
            <a href="{{ route('campaign.show', $campaign) }}" class="fr-brand">
                @if(!empty($campaign->branding['logo']))
                    <img src="{{ Storage::disk('public')->url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
                @else
                    <span class="fr-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 2.5c3.6 4.3 6.5 8 6.5 11.4A6.5 6.5 0 0 1 5.5 13.9C5.5 10.5 8.4 6.8 12 2.5Z"/></svg>
                    </span>
                    <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
                @endif
            </a>
            <a href="{{ route('campaign.show', $campaign) }}#participar" class="fr-header-cta">Participar</a>
        </div>
    </header>

    <main class="lp-main">
        @yield('content')
    </main>

    <footer class="lp-footer fr-footer">
        <svg class="fr-wave" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 48c160-32 320-40 480-24s320 48 480 40 320-48 480-48v64H0Z"/></svg>
        <div class="lp-container fr-footer-inner">
            <span class="fr-footer-brand">{{ $campaign->brand?->name }}</span>
            <nav class="fr-footer-links" aria-label="Enlaces legales">
                <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">Bases y condiciones</a>
                <span aria-hidden="true">·</span>
                <span>{{ $campaign->name }}</span>
            </nav>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
