@if(\App\Support\Turnstile::enabled())
    {{-- Cloudflare Turnstile: casi siempre invisible; solo pide interacción si sospecha. --}}
    <div class="cf-turnstile" data-sitekey="{{ \App\Support\Turnstile::siteKey() }}" data-language="es" data-theme="{{ isset($theme) && $theme->isDark() ? 'dark' : 'light' }}" data-size="flexible"></div>
    @once
        @push('scripts')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce
@endif
