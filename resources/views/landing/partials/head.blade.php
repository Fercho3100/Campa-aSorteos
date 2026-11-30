{{-- Cabecera común a todas las plantillas: tipografías, CSS de la plantilla y tokens del tema. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<script>document.documentElement.classList.replace('no-js', 'js')</script>
<title>{{ $title ?? $campaign->name }}</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($campaign->name.' · '.$campaign->brand?->name, 150) }}">
<meta name="theme-color" content="{{ $theme->tokens['primary_color'] }}">
<link rel="preconnect" href="https://fonts.bunny.net">
<link rel="stylesheet" href="{{ $theme->fontsUrl() }}">
@vite(['resources/css/app.css', $tpl->stylesheet(), 'resources/js/landing.js'])
<style>:root { {{ $theme->cssVariables() }} }</style>
