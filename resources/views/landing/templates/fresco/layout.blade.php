@php
    // Acento para TEXTOS y enlaces: el primer candidato (primario → mezclas con el texto → texto)
    // que se lea con contraste AA (≥ 4,5) sobre todos los fondos donde aparece: el fondo, el
    // "cielo" (secundario sobre fondo) y los tintes del primario. Otro para superficies blancas
    // fijas (tarjeta ilustrada, chips). Valores ya validados por Theme (hex).
    $frT = $theme->tokens;
    $frRgb = fn (string $h) => array_map('hexdec', str_split(ltrim(strlen($h) === 4 ? preg_replace('/(.)/', '$1$1', ltrim($h, '#')) : $h, '#'), 2));
    $frMix = function (string $a, string $b, float $wa) use ($frRgb): string {
        [$x, $y] = [$frRgb($a), $frRgb($b)];
        return '#'.implode('', array_map(fn ($i) => str_pad(dechex((int) round($x[$i] * $wa + $y[$i] * (1 - $wa))), 2, '0', STR_PAD_LEFT), [0, 1, 2]));
    };
    $frPick = function (array $grounds) use ($frT, $frMix) {
        $candidates = [$frT['primary_color'], $frMix($frT['primary_color'], $frT['text_color'], .72), $frMix($frT['primary_color'], $frT['text_color'], .5), $frMix($frT['primary_color'], $frT['text_color'], .25), $frT['text_color']];
        foreach ($candidates as $c) {
            if (collect($grounds)->every(fn ($g) => \App\Landing\Theme::contrast($c, $g) >= 4.5)) {
                return $c;
            }
        }
        return \App\Landing\Theme::readableOn($grounds[0]);
    };
    $frBg = $frT['background_color'];
    $frAccent = $frPick([$frBg, $frMix($frT['secondary_color'], $frBg, .42), $frMix($frT['primary_color'], $frBg, .14), $frMix($frBg, '#ffffff', .88)]);
    $frAccentOnWhite = collect([$frT['primary_color'], $frMix($frT['primary_color'], '#0b1a17', .6), $frMix($frT['primary_color'], '#0b1a17', .35)])
        ->first(fn ($c) => \App\Landing\Theme::contrast($c, '#ffffff') >= 4.5 && \App\Landing\Theme::contrast($c, $frMix($frT['primary_color'], '#ffffff', .1)) >= 4.5) ?? '#0b1a17';
@endphp
<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
    <style>.lp-fresco { --fr-accent: {{ $frAccent }}; --fr-accent-w: {{ $frAccentOnWhite }}; }</style>
</head>
<body class="lp lp-fresco">
    @isset($registrationFields)<a href="#participar" class="lp-skip">{{ $tx('skip_link') }}</a>@endisset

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
                    <img src="{{ \App\Landing\Media::url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
                @else
                    <span class="fr-brand-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M12 2.5c3.6 4.3 6.5 8 6.5 11.4A6.5 6.5 0 0 1 5.5 13.9C5.5 10.5 8.4 6.8 12 2.5Z"/></svg>
                    </span>
                    <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
                @endif
            </a>
            <a href="{{ route('campaign.show', $campaign) }}#participar" class="fr-header-cta">{{ $tx('header_cta') }}</a>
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
                <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('footer_terms') }}</a>
                <span aria-hidden="true">·</span>
                <span>{{ $campaign->name }}</span>
            </nav>
        </div>
    </footer>
    @isset($registrationFields)
        @if($campaign->isOpen())
            {{-- Atajo fijo en celular: se oculta solo cuando el formulario está a la vista (CSS, sin JS). --}}
            <a href="#participar" class="lp-btn fr-float-cta" aria-hidden="true" tabindex="-1">{{ $tx('float_cta') }}</a>
        @endif
    @endisset
    @stack('scripts')
</body>
</html>
