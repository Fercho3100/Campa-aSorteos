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
{{-- Sin escapar a propósito: Theme valida todo (colores hex, fuentes y radios de una lista cerrada en config).
     Con {{ }} las comillas de las fuentes salían como &#039; y el CSS quedaba inválido. --}}
<style>:root { {!! $theme->cssVariables() !!} }</style>
@if($designerEmbed ?? false)
    {{-- Vista previa dentro del diseñador: nada se envía ni navega (no crea participaciones por accidente). --}}
    <script>
        document.addEventListener('submit', (e) => e.preventDefault(), true);
        document.addEventListener('click', (e) => {
            const a = e.target.closest('a[href]');
            if (a && !a.getAttribute('href').startsWith('#')) e.preventDefault();
        }, true);
    </script>
@endif
