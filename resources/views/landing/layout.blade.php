@php($b = $campaign->branding ?? [])
<!DOCTYPE html>
<html lang="es" class="no-js">
<head>
    <script>document.documentElement.classList.replace('no-js', 'js')</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $campaign->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/landing.js'])
    <style>
        :root {
            --brand: {{ $b['primary_color'] ?? '#1d4ed8' }};
            --brand-2: {{ $b['secondary_color'] ?? '#facc15' }};
        }
        .bg-brand { background: var(--brand); }
        .text-brand { color: var(--brand); }
        .bg-brand-2 { background: var(--brand-2); }
        .btn { background: var(--brand); color: #fff; border-radius: .75rem; padding: .85rem 1.25rem; font-weight: 600; width: 100%; }
        .field { width: 100%; border: 1px solid #d4d4d8; border-radius: .6rem; padding: .7rem .8rem; }
        .label { display:block; font-size: .875rem; font-weight: 600; margin-bottom: .25rem; }
    </style>
</head>
<body class="min-h-screen bg-zinc-50 text-zinc-900">
    <header class="bg-brand text-white">
        <div class="mx-auto max-w-xl px-5 py-4 flex items-center gap-3">
            @if(!empty($b['logo']))
                <img src="{{ Storage::disk('public')->url($b['logo']) }}" alt="{{ $campaign->brand->name }}" class="h-10">
            @endif
            <span class="font-semibold">{{ $campaign->name }}</span>
        </div>
    </header>
    <main class="mx-auto max-w-xl px-5 py-8 space-y-10">
        @yield('content')
    </main>
    <footer class="mx-auto max-w-xl px-5 pb-10 text-sm text-zinc-500">
        <a href="{{ route('campaign.terms', $campaign) }}" class="underline">Bases y condiciones</a>
    </footer>
    @stack('scripts')
</body>
</html>
