{{--
    Vista previa en vivo del diseñador. Dos iframes (doble buffer): el nuevo carga oculto y,
    al terminar, toma el lugar del visible con el mismo scroll → sin parpadeo ni saltos.
    wire:ignore: Livewire no toca los iframes; se recargan solo con el evento landing-draft-updated.
--}}
<div
    wire:ignore
    x-data="{
        screensUrl: @js($screensUrl),
        version: @js($version),
        screen: 'inicio',
        device: 'mobile',
        active: 0,
        loading: false,
        widths: { mobile: 390, tablet: 768, desktop: 1280 },
        stageW: 0,
        stageH: 0,
        // Se dibuja al ancho real del dispositivo y se achica para que entre (como un zoom).
        get scale() { return this.stageW ? Math.min(1, this.stageW / this.widths[this.device]) : 1 },
        get viewportStyle() {
            const w = this.widths[this.device], s = this.scale
            return `width:${w}px;height:${this.stageH / s}px;transform:scale(${s});margin-left:${Math.max(0, (this.stageW - w * s) / 2)}px`
        },
        src() {
            return this.screensUrl.replace('__screen__', this.screen) + '?borrador=1&embed=1&v=' + this.version
        },
        frame(i) { return this.$refs['frame' + i] },
        reload() {
            const current = this.frame(this.active)
            const next = this.frame(1 - this.active)
            let y = 0
            try { y = current.contentWindow.scrollY } catch (e) {}
            this.loading = true
            next.onload = () => {
                try { next.contentWindow.scrollTo(0, y) } catch (e) {}
                this.active = 1 - this.active
                this.loading = false
            }
            next.src = this.src()
        },
        hint: '',
        // Clic en una sección de la vista previa → abrir esa sección del formulario.
        select({ index, blockType }) {
            this.hint = ''
            let target = null
            if (index !== null) {
                const key = Object.keys(this.$wire.data?.content ?? {})[index]
                target = key && document.querySelector(`[x-sortable-item='${CSS.escape(key)}']`)
                if (target && window.Alpine?.$data(target)?.isCollapsed) Alpine.$data(target).isCollapsed = false
            } else if (blockType === 'faq') {
                target = document.querySelector('[data-lpd-field=faq]')
            } else {
                this.hint = blockType === 'participate'
                    ? 'El formulario para participar se agrega solo y siempre está. Podés moverlo agregando la sección «Formulario para participar».'
                    : ''
            }
            if (!target) return
            target.scrollIntoView({ behavior: 'smooth', block: 'start' })
            target.classList.remove('lpd-flash')
            void target.offsetWidth
            target.classList.add('lpd-flash')
            setTimeout(() => target.classList.remove('lpd-flash'), 1800)
        },
        init() {
            window.addEventListener('message', (e) => {
                if (e.origin === location.origin && e.data?.type === 'lp-designer-select') this.select(e.data)
            })
            new ResizeObserver(([e]) => { this.stageW = e.contentRect.width; this.stageH = e.contentRect.height }).observe(this.$refs.stage)
            this.frame(0).src = this.src()
            this.$watch('screen', () => this.reload())
        },
    }"
    x-on:landing-draft-updated.window="version = $event.detail.version; reload()"
    class="lpd"
>
    {{-- Estilos propios: el panel no compila utilidades de Tailwind de vistas nuestras. --}}
    <style>
        .lpd { position: relative; }
        @media (min-width: 1280px) { .lpd { position: sticky; top: 5rem; } }
        .lpd-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin-bottom: .75rem; }
        .lpd-label { display: flex; align-items: center; gap: .5rem; font-size: .875rem; }
        .lpd-muted { color: rgb(107 114 128); font-size: .8125rem; }
        .lpd-select { border: 1px solid rgb(209 213 219); border-radius: .5rem; background: #fff; padding: .3rem 2rem .3rem .6rem; font-size: .875rem; }
        .lpd-devices { display: flex; gap: .25rem; padding: .25rem; border-radius: .6rem; background: rgb(243 244 246); }
        .lpd-devices button { border-radius: .45rem; padding: .3rem .75rem; font-size: .8125rem; font-weight: 500; color: rgb(107 114 128); }
        .lpd-devices button[aria-pressed="true"] { background: #fff; color: rgb(17 24 39); box-shadow: 0 1px 2px rgb(0 0 0 / .08); }
        .lpd-stage { height: calc(100vh - 13rem); min-height: 520px; overflow: hidden; border: 1px solid rgb(229 231 235); border-radius: .85rem; background: rgb(243 244 246); }
        .lpd-viewport { position: relative; transform-origin: top left; transition: width .25s ease, transform .25s ease, margin .25s ease; box-shadow: 0 0 0 1px rgb(0 0 0 / .06); }
        .lpd-viewport iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; background: #fff; }
        .lpd-hint { margin: -.25rem 0 .75rem; padding: .5rem .75rem; border-radius: .5rem; background: rgb(254 243 199); color: rgb(120 53 15); font-size: .8125rem; }
        .lpd-tip { margin: 0 0 .75rem; font-size: .8125rem; color: rgb(107 114 128); }
        @keyframes lpd-flash { 0%, 60% { box-shadow: 0 0 0 3px #f59e0b; } 100% { box-shadow: 0 0 0 3px transparent; } }
        .lpd-flash { animation: lpd-flash 1.8s ease-out; border-radius: .75rem; scroll-margin-top: 6rem; }
        .dark .lpd-muted { color: rgb(156 163 175); }
        .dark .lpd-tip { color: rgb(156 163 175); }
        .dark .lpd-select { background: rgb(255 255 255 / .05); border-color: rgb(255 255 255 / .1); color: #fff; }
        .dark .lpd-devices { background: rgb(255 255 255 / .05); }
        .dark .lpd-devices button { color: rgb(156 163 175); }
        .dark .lpd-devices button[aria-pressed="true"] { background: rgb(255 255 255 / .1); color: #fff; }
        .dark .lpd-stage { background: rgb(17 24 39); border-color: rgb(255 255 255 / .1); }
    </style>

    <div class="lpd-bar">
        <label class="lpd-label">
            <span class="lpd-muted">Pantalla</span>
            <select x-model="screen" class="lpd-select">
                <option value="inicio">Inicio</option>
                <option value="participar">Formulario (registrado)</option>
                <option value="gana">Resultado: gana</option>
                <option value="pierde">Resultado: no gana</option>
                <option value="bases">Bases</option>
            </select>
        </label>

        <div class="lpd-devices" role="group" aria-label="Tamaño de pantalla">
            <template x-for="[key, label] in [['mobile', 'Celular'], ['tablet', 'Tablet'], ['desktop', 'Computadora']]" :key="key">
                <button type="button" x-on:click="device = key" x-text="label" :aria-pressed="(device === key).toString()"></button>
            </template>
        </div>

        <span class="lpd-muted" x-text="(loading ? 'Actualizando…' : 'Sin publicar') + (scale < 1 ? ` · ${Math.round(scale * 100)} %` : '')">Sin publicar</span>
    </div>

    <p class="lpd-tip">Tocá una sección de la vista previa para editarla.</p>
    <p class="lpd-hint" x-show="hint" x-text="hint" x-cloak role="status"></p>

    <div class="lpd-stage" x-ref="stage">
        <div class="lpd-viewport" :style="viewportStyle">
            <iframe x-ref="frame0" title="Vista previa de la landing" :style="active === 0 ? '' : 'visibility:hidden'"></iframe>
            <iframe x-ref="frame1" title="Vista previa de la landing" aria-hidden="true" :style="active === 1 ? '' : 'visibility:hidden'"></iframe>
        </div>
    </div>
</div>
