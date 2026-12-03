{{-- Íconos simples de redes (dibujados aquí, sin dependencias). Usan el color del texto. --}}
<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false" class="lp-social-svg">
    @switch($network)
        @case('facebook')
            <path fill="currentColor" d="M13.6 21.5v-8h2.7l.4-3.2h-3.1V8.3c0-.9.3-1.5 1.6-1.5h1.6V4a22 22 0 0 0-2.4-.1c-2.4 0-4 1.4-4 4.1v2.3H7.7v3.2h2.7v8Z"/>
            @break
        @case('instagram')
            <rect x="3.5" y="3.5" width="17" height="17" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.2" cy="6.8" r="1.2" fill="currentColor"/>
            @break
        @case('tiktok')
            <path fill="currentColor" d="M15.6 3c.3 2.3 1.7 3.9 4.1 4.1v3.3a7 7 0 0 1-4-1.3v6.1a5.6 5.6 0 1 1-5.6-5.6c.3 0 .6 0 .9.1v3.4a2.3 2.3 0 1 0 1.5 2.1V3Z"/>
            @break
        @case('youtube')
            <path fill="currentColor" d="M21.6 7.2a2.6 2.6 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.6 2.6 0 0 0 2.4 7.2 27 27 0 0 0 2 12a27 27 0 0 0 .4 4.8 2.6 2.6 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.6 2.6 0 0 0 1.8-1.8A27 27 0 0 0 22 12a27 27 0 0 0-.4-4.8ZM10 15V9l5.2 3Z"/>
            @break
        @case('x')
            <path fill="currentColor" d="M17.3 3.5h3l-6.6 7.5 7.8 9.5h-6.1l-4.8-6-5.4 6h-3l7-8-7.4-9h6.2l4.3 5.5Zm-1 15.2h1.7L7.8 5.2H6Z"/>
            @break
        @case('whatsapp')
            <path fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round" d="M12 3.2a8.8 8.8 0 0 0-7.6 13.2L3.3 20.7l4.4-1.1A8.8 8.8 0 1 0 12 3.2Z"/><path fill="currentColor" d="M9.2 7.6c.3 0 .5 0 .7.5l.8 1.9c.1.3 0 .5-.1.7l-.6.7c.6 1.2 1.6 2.2 2.9 2.9l.7-.7c.2-.2.4-.3.7-.2l1.9.9c.3.1.4.3.3.6-.2 1.1-1.2 1.8-2.2 1.7-3.4-.4-6.2-3.2-6.6-6.6-.1-1 .5-2.3 1.5-2.4Z"/>
            @break
        @default
            <circle cx="12" cy="12" r="8.8" fill="none" stroke="currentColor" stroke-width="1.9"/><path fill="none" stroke="currentColor" stroke-width="1.7" d="M3.5 12h17M12 3.2c2.4 2.4 3.5 5.5 3.5 8.8s-1.1 6.4-3.5 8.8c-2.4-2.4-3.5-5.5-3.5-8.8s1.1-6.4 3.5-8.8Z"/>
    @endswitch
</svg>
