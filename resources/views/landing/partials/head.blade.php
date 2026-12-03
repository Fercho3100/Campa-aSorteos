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
    {{-- Vista previa dentro del diseñador: nada se envía ni navega (no crea participaciones por accidente).
         Al pasar el mouse se resalta la sección y al tocarla se avisa al panel para abrir su edición. --}}
    <style>
        .lp-designer-hover { outline: 2px dashed #f59e0b !important; outline-offset: -2px; cursor: pointer; }
        .lp-designer-tag {
            position: fixed; z-index: 2147483647; pointer-events: none; display: none;
            background: #f59e0b; color: #111827; font: 600 12px/1.2 system-ui, sans-serif;
            padding: 4px 8px; border-radius: 6px; box-shadow: 0 2px 6px rgb(0 0 0 / .2);
        }
    </style>
    <script>
        (() => {
            document.addEventListener('submit', (e) => e.preventDefault(), true);

            // Elemento raíz de la sección que contiene a `el` (hermano siguiente de una marca <template data-lp-block>).
            const blockOf = (el) => {
                for (let node = el; node && node !== document.body; node = node.parentElement) {
                    const prev = node.previousElementSibling;
                    if (prev && prev.matches('template[data-lp-block]')) return { root: node, marker: prev };
                }
                return null;
            };

            let tag, current;
            const clear = () => { current?.classList.remove('lp-designer-hover'); current = null; if (tag) tag.style.display = 'none'; };

            document.addEventListener('mousemove', (e) => {
                const hit = blockOf(e.target);
                if (!hit) return clear();
                if (hit.root !== current) {
                    clear();
                    current = hit.root;
                    current.classList.add('lp-designer-hover');
                }
                tag ??= document.body.appendChild(Object.assign(document.createElement('div'), { className: 'lp-designer-tag' }));
                const editable = hit.marker.dataset.lpBlock !== '';
                tag.textContent = hit.marker.dataset.lpLabel + (editable ? ' · tocá para editar' : ' · se agrega sola');
                tag.style.display = 'block';
                tag.style.left = Math.min(e.clientX + 12, innerWidth - tag.offsetWidth - 8) + 'px';
                tag.style.top = Math.max(e.clientY - 30, 8) + 'px';
            });
            document.addEventListener('mouseleave', clear);

            document.addEventListener('click', (e) => {
                const hit = blockOf(e.target);
                const a = e.target.closest('a[href]');
                if (hit || (a && !a.getAttribute('href').startsWith('#'))) e.preventDefault();
                if (!hit) return;
                window.parent.postMessage({
                    type: 'lp-designer-select',
                    index: hit.marker.dataset.lpBlock === '' ? null : Number(hit.marker.dataset.lpBlock),
                    blockType: hit.marker.dataset.lpType,
                }, location.origin);
            }, true);
        })();
    </script>
@endif
