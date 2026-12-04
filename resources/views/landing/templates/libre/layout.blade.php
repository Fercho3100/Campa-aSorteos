<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    @include('landing.partials.head')
</head>
<body class="lp lp-libre">
    @isset($registrationFields)<a href="#participar" class="lp-skip">{{ $tx('skip_link') }}</a>@endisset
    <header class="lp-header">
        <div class="lp-container lp-header-inner lp-narrow">
            @if(!empty($campaign->branding['logo']))
                <img src="{{ \App\Landing\Media::url($campaign->branding['logo']) }}" alt="{{ $campaign->brand?->name }}" class="lp-logo">
            @else
                <span class="lp-brand-name">{{ $campaign->brand?->name }}</span>
            @endif
        </div>
    </header>
    <main class="lp-container lp-main">
        @yield('content')
    </main>
    <footer class="lp-footer lp-container lp-narrow">
        <a href="{{ route('campaign.terms', $campaign) }}" class="lp-link">{{ $tx('footer_terms') }}</a>
        <span>·</span>
        <span>{{ $campaign->brand?->name }}</span>
    </footer>
    @stack('scripts')
</body>
</html>
