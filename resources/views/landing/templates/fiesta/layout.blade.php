<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
</head>
<body class="lp lp-fiesta">
    @isset($registrationFields)<a href="#participar" class="lp-skip">{{ $tx('skip_link') }}</a>@endisset
    <header class="lp-header fi-header">
        <div class="fi-wrap fi-header-inner">
            <a href="{{ route('campaign.show', $campaign) }}" class="fi-brand">
                @if(!empty($campaign->branding['logo']))
                    <img src="{{ \App\Landing\Media::url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
                @else
                    <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
                @endif
            </a>
            <a href="{{ route('campaign.show', $campaign) }}#participar" class="fi-header-cta">{{ $tx('header_cta', 'Participá') }}</a>
        </div>
    </header>
    <main class="fi-main">
        @yield('content')
    </main>
    <footer class="lp-footer fi-footer">
        <div class="fi-wrap fi-footer-inner">
            <p class="fi-footer-brand">{{ $campaign->brand?->name }}</p>
            <nav class="fi-footer-links" aria-label="Enlaces legales">
                <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('footer_terms') }}</a>
                <a href="{{ route('campaign.show', $campaign) }}#participar" class="lp-link">{{ $tx('header_cta') }}</a>
            </nav>
            <p class="fi-footer-note">{{ $campaign->name }} · {{ $tx('footer_note') }}</p>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
