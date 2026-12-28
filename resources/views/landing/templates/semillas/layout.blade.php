@php
    // Colores derivados con contraste verificado (valores ya validados por Theme, hex):
    //  $ssInk: texto sobre el primario (solo textos grandes o en negrita grande → AA 3:1).
    //  $ssDeep: primario oscurecido hasta que el texto blanco se lea (AA 4,5:1): botones, pie, tarjeta destacada.
    //  $ssAccent: primario para TEXTOS sobre el fondo y sobre blanco (AA 4,5:1).
    $ssT = $theme->tokens;
    $ssRgb = fn (string $h) => array_map('hexdec', str_split(strlen(ltrim($h, '#')) === 3 ? preg_replace('/(.)/', '$1$1', ltrim($h, '#')) : ltrim($h, '#'), 2));
    $ssMix = function (string $a, string $b, float $wa) use ($ssRgb): string {
        [$x, $y] = [$ssRgb($a), $ssRgb($b)];
        return '#'.implode('', array_map(fn ($i) => str_pad(dechex((int) round($x[$i] * $wa + $y[$i] * (1 - $wa))), 2, '0', STR_PAD_LEFT), [0, 1, 2]));
    };
    $ssC = fn ($a, $b) => \App\Landing\Theme::contrast($a, $b);
    $ssShades = array_map(fn ($w) => $ssMix($ssT['primary_color'], '#06200f', $w), [1, .85, .7, .55, .4, .25]);
    $ssInk = $ssC($ssT['primary_color'], '#ffffff') >= 3 ? '#ffffff' : '#111827';
    $ssDeep = collect($ssShades)->first(fn ($c) => $ssC($c, '#ffffff') >= 4.5) ?? '#06200f';
    $ssAccent = collect($ssShades)->first(fn ($c) => $ssC($c, '#ffffff') >= 4.5 && $ssC($c, $ssT['background_color']) >= 4.5) ?? $ssT['text_color'];
@endphp
<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
    <style>.lp-semillas { --ss-ink: {{ $ssInk }}; --ss-deep: {{ $ssDeep }}; --ss-accent: {{ $ssAccent }}; }</style>
</head>
<body class="lp lp-semillas">
    @isset($registrationFields)<a href="#participar" class="lp-skip">{{ $tx('skip_link') }}</a>@endisset

    {{-- Peón de maní reutilizable (decoración). --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
        <defs>
            <symbol id="ss-peanut" viewBox="-20 -34 40 68">
                <path d="M0-32c9.5 0 16 6.5 16 15.5 0 7-5.5 10-6.5 17 1 7 6.5 10 6.5 17C16 26 9.5 32 0 32s-16-6-16-14.5c0-7 5.5-10 6.5-17-1-7-6.5-10-6.5-17C-16-25.5-9.5-32 0-32Z" fill="#e2b273" stroke="#b9823f" stroke-width="1.5"/>
                <g fill="#b9823f" opacity=".55"><circle cx="-6" cy="-22" r="1.6"/><circle cx="3" cy="-24" r="1.6"/><circle cx="8" cy="-15" r="1.6"/><circle cx="-2" cy="-13" r="1.6"/><circle cx="-8" cy="-8" r="1.4"/><circle cx="-5" cy="12" r="1.6"/><circle cx="5" cy="10" r="1.6"/><circle cx="8" cy="20" r="1.6"/><circle cx="-2" cy="22" r="1.6"/><circle cx="-9" cy="22" r="1.4"/><circle cx="1" cy="1" r="1.3"/></g>
                <path d="M-9-26c-3 3-4 7-3.5 11" fill="none" stroke="#fff" stroke-opacity=".45" stroke-width="2.5" stroke-linecap="round"/>
            </symbol>
            <symbol id="ss-leaf" viewBox="0 0 60 40">
                <path d="M2 36C10 10 34 0 58 4 52 26 30 40 2 36Z" fill="#2fae4e"/>
                <path d="M4 35C20 24 36 14 56 6" fill="none" stroke="#167a33" stroke-width="2" stroke-linecap="round"/>
            </symbol>
        </defs>
    </svg>

    <header class="lp-header ss-header">
        <div class="lp-container lp-header-inner">
            <a href="{{ route('campaign.show', $campaign) }}" class="ss-brand">
                @if(!empty($campaign->branding['logo']))
                    <img src="{{ \App\Landing\Media::url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
                @else
                    <svg viewBox="0 0 40 68" width="18" height="30" aria-hidden="true"><use href="#ss-peanut"/></svg>
                    <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
                @endif
            </a>
            <a href="{{ route('campaign.show', $campaign) }}#participar" class="ss-header-cta">{{ $tx('header_cta') }}</a>
        </div>
    </header>

    <main class="lp-main">
        @yield('content')
    </main>

    <footer class="lp-footer ss-footer">
        <svg class="ss-footer-wave" viewBox="0 0 1440 70" preserveAspectRatio="none" aria-hidden="true"><path fill="currentColor" d="M0 40c120-26 260-38 420-22s300 40 470 34 330-46 550-38v56H0Z"/></svg>
        <div class="ss-footer-inner">
            <div class="lp-container ss-footer-grid">
                <span class="ss-footer-brand">{{ $campaign->brand?->name }}</span>
                <nav class="ss-footer-links" aria-label="Enlaces legales">
                    <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('footer_terms') }}</a>
                    <span aria-hidden="true">·</span>
                    <span>{{ $campaign->name }}</span>
                </nav>
            </div>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
