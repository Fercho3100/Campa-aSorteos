@php
    // Premium se adapta a la paleta de la marca: si el fondo es claro u oscuro cambia el
    // esquema de los controles nativos, y el color de acento (filetes, numerales, títulos
    // pequeños) se elige entre primario → secundario → texto, el primero que se lea bien
    // sobre el fondo (WCAG ≥ 4,5). Los valores ya vienen validados por Theme (hex).
    $pmTokens = $theme->tokens;
    $pmBg = $pmTokens['background_color'];
    $pmDark = $theme->isDark();
    $pmAccent = collect([$pmTokens['primary_color'], $pmTokens['secondary_color']])
        ->first(fn ($c) => \App\Landing\Theme::contrast($c, $pmBg) >= 4.5) ?? $pmTokens['text_color'];
    // Botón primario poco visible sobre el fondo → se le agrega un filete de acento.
    $pmEdge = \App\Landing\Theme::contrast($pmTokens['primary_color'], $pmBg) < 3;
    // Tipografías redefinidas con respaldo serif para el titular (si la fuente web no
    // carga, se mantiene el carácter elegante). Valores de la config: lista cerrada,
    // nunca datos de la marca.
    $pmFont = config('landing.fonts')[$pmTokens['font_pair']];
    $pmCss = "--lp-font-heading: '{$pmFont['heading']}', Georgia, 'Times New Roman', serif; --lp-font-body: '{$pmFont['body']}', ui-sans-serif, system-ui, sans-serif;";
@endphp
<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
    <style>:root { --pm-accent: {{ $pmAccent }}; {!! $pmCss !!} }</style>
</head>
<body class="lp lp-premium {{ $pmDark ? 'pm-dark' : 'pm-light' }} {{ $pmEdge ? 'pm-edge' : '' }}">
    @isset($registrationFields)<a href="#participar" class="lp-skip">{{ $tx('skip_link') }}</a>@endisset
    <header class="lp-header pm-header">
        <div class="lp-container lp-header-inner pm-header-inner">
            <span class="pm-rule" aria-hidden="true"></span>
            <a href="{{ route('campaign.show', $campaign) }}" class="pm-brand">
                @if(!empty($campaign->branding['logo']))
                    <img src="{{ \App\Landing\Media::url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
                @else
                    <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
                @endif
            </a>
            <span class="pm-rule" aria-hidden="true"></span>
            @isset($registrationFields)
                <a href="#participar" class="pm-header-cta">{{ $tx('header_cta') }}</a>
            @endisset
        </div>
    </header>
    <main class="lp-container lp-main">
        @yield('content')
    </main>
    <footer class="lp-footer lp-container pm-footer">
        <span class="pm-footer-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="14" height="14"><path d="M12 0 L14 10 L24 12 L14 14 L12 24 L10 14 L0 12 L10 10 Z" fill="currentColor"/></svg>
        </span>
        <p class="pm-footer-links">
            <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('footer_terms') }}</a>
            <span aria-hidden="true">·</span>
            <span>{{ $campaign->brand?->name }}</span>
        </p>
    </footer>
    @stack('scripts')
</body>
</html>
