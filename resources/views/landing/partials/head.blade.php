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
        /* Textos editables: un recuadro encima (sirve también para <text> de SVG, que no admite outline). */
        .lp-designer-box {
            position: absolute; z-index: 2147483646; pointer-events: none; border-radius: 6px;
            outline: 2px solid #2563eb; outline-offset: 3px; background: rgb(37 99 235 / .08);
        }
        .lp-designer-box.is-focus { outline-width: 3px; animation: lp-designer-pulse 1.4s ease-out 2; }
        .lp-designer-box-label {
            position: absolute; left: -3px; bottom: calc(100% + 6px); white-space: nowrap;
            background: #2563eb; color: #fff; font: 600 12px/1.2 system-ui, sans-serif; padding: 4px 8px; border-radius: 6px;
        }
        @keyframes lp-designer-pulse { 0% { box-shadow: 0 0 0 0 rgb(37 99 235 / .5); } 100% { box-shadow: 0 0 0 14px rgb(37 99 235 / 0); } }
        [data-lp-text] { cursor: text; }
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

            // --- Textos editables: Texts::marker() deja al final de cada texto una marca invisible con su
            // clave («p:clave» de la página o «b:clave» de la sección). Se lee, se quita y queda data-lp-text.
            const LABELS = @json(\App\Landing\Texts::labels());
            const DIGITS = { '\u200B': 0, '\u200C': 1, '\u200D': 2, '\u2060': 3 };
            const MARK = /\u2063([\u200B\u200C\u200D\u2060]+)\u2064/g;
            const decode = (s) => {
                let out = '';
                for (let i = 0; i + 3 < s.length; i += 4) {
                    out += String.fromCharCode((DIGITS[s[i]] << 6) | (DIGITS[s[i + 1]] << 4) | (DIGITS[s[i + 2]] << 2) | DIGITS[s[i + 3]]);
                }
                return out;
            };
            const scan = (root) => {
                const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
                const found = [];
                for (let node = walker.nextNode(); node; node = walker.nextNode()) {
                    if (node.data.includes('\u2063')) found.push(node);
                }
                for (const node of found) {
                    let key = null;
                    node.data = node.data.replace(MARK, (m, code) => { key ??= decode(code); return ''; });
                    const el = node.parentElement;
                    if (key && el && !el.hasAttribute('data-lp-text')) el.setAttribute('data-lp-text', key);
                }
            };
            scan(document.documentElement);
            // Alpine cambia algunos textos después (juegos, «Copiar comprobante»): se vuelven a leer.
            new MutationObserver((records) => {
                for (const r of records) {
                    const n = r.type === 'characterData' ? r.target.parentElement : r.target;
                    if (n && n.textContent.includes('\u2063')) scan(n);
                }
            }).observe(document.documentElement, { subtree: true, childList: true, characterData: true });

            const box = (el, label, focus) => {
                const b = document.body.appendChild(Object.assign(document.createElement('div'), { className: 'lp-designer-box' + (focus ? ' is-focus' : '') }));
                const r = el.getBoundingClientRect();
                Object.assign(b.style, { left: r.left + scrollX + 'px', top: r.top + scrollY + 'px', width: r.width + 'px', height: r.height + 'px' });
                if (label) b.appendChild(Object.assign(document.createElement('span'), { className: 'lp-designer-box-label', textContent: label }));
                return b;
            };
            const visible = (el) => el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
            let hoverBox = null, focusBoxes = [];
            const clearHover = () => { hoverBox?.remove(); hoverBox = null; };
            const clearFocus = () => { focusBoxes.forEach((b) => b.remove()); focusBoxes = []; };

            // El panel pide resaltar el texto de un campo (al tocarlo o pasar el mouse).
            window.addEventListener('message', async (e) => {
                if (e.origin !== location.origin || e.data?.type !== 'lp-designer-highlight') return;
                const { key, index, scroll } = e.data;
                clearFocus();
                let scope = document;
                if (key.startsWith('b:') && index !== null) {
                    scope = document.querySelector(`template[data-lp-block="${index}"]`)?.nextElementSibling;
                }
                const all = scope ? [...scope.querySelectorAll(`[data-lp-text="${CSS.escape(key)}"]`)] : [];
                let els = all.filter(visible);
                // El texto del resultado queda oculto mientras corre el juego: se salta la animación.
                if (!els.length && all.length && window.Alpine) {
                    document.querySelectorAll('[x-data]').forEach((el) => {
                        const game = window.Alpine.$data(el);
                        if (typeof game?.finish === 'function' && game.state !== 'done') game.finish(false);
                    });
                    await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
                    els = all.filter(visible);
                }
                window.parent.postMessage({ type: 'lp-designer-text-found', key, found: els.length > 0 }, location.origin);
                if (!els.length) return;
                if (scroll) els[0].scrollIntoView({ block: 'center', behavior: 'instant' });
                requestAnimationFrame(() => { focusBoxes = els.map((el, i) => box(el, i === 0 ? LABELS[key] : null, true)); });
            });

            let tag, current;
            const clear = () => { current?.classList.remove('lp-designer-hover'); current = null; if (tag) tag.style.display = 'none'; };

            document.addEventListener('mousemove', (e) => {
                const textEl = e.target.closest?.('[data-lp-text]');
                if (textEl !== (hoverBox?._el ?? null)) {
                    clearHover();
                    if (textEl) { hoverBox = box(textEl, null, false); hoverBox._el = textEl; }
                }
                const hit = blockOf(e.target);
                if (!hit) return clear();
                if (hit.root !== current) {
                    clear();
                    current = hit.root;
                    current.classList.add('lp-designer-hover');
                }
                tag ??= document.body.appendChild(Object.assign(document.createElement('div'), { className: 'lp-designer-tag' }));
                const editable = hit.marker.dataset.lpBlock !== '';
                tag.textContent = textEl
                    ? (LABELS[textEl.dataset.lpText] ?? 'Texto') + ' · tocá para editar'
                    : hit.marker.dataset.lpLabel + (editable ? ' · tocá para editar' : ' · se agrega sola');
                tag.style.display = 'block';
                tag.style.left = Math.min(e.clientX + 12, innerWidth - tag.offsetWidth - 8) + 'px';
                tag.style.top = Math.max(e.clientY - 30, 8) + 'px';
            });
            document.addEventListener('mouseleave', () => { clear(); clearHover(); });
            addEventListener('scroll', clearHover, { passive: true });

            document.addEventListener('click', (e) => {
                const hit = blockOf(e.target);
                const a = e.target.closest('a[href]');
                if (hit || (a && !a.getAttribute('href').startsWith('#'))) e.preventDefault();
                const textEl = e.target.closest('[data-lp-text]');
                if (textEl) {
                    e.preventDefault();
                    const key = textEl.dataset.lpText;
                    window.parent.postMessage({
                        type: 'lp-designer-text-select',
                        key,
                        index: key.startsWith('b:') && hit && hit.marker.dataset.lpBlock !== '' ? Number(hit.marker.dataset.lpBlock) : null,
                    }, location.origin);
                    return;
                }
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
