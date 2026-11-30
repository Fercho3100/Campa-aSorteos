/*
 * Juegos de la landing: tómbola, ruleta y raspadita.
 *
 * Invariante 3: el resultado YA está decidido y guardado en el servidor. Estos
 * componentes solo lo presentan: reciben `result` ('won' | 'lost') desde el HTML
 * y animan hasta mostrarlo. Nada de lo que pase aquí cambia el resultado.
 */

/** Como `{ ...base, ...ext }` pero conservando getters (el spread los evalúa y los congela). */
const extend = (base, ext) => Object.defineProperties(base, Object.getOwnPropertyDescriptors(ext))

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches

/** Estado común: listo → jugando → revelado. */
function base({ result, key }) {
    return {
        result,
        state: 'ready',
        get won() { return this.result === 'won' },
        get revealed() { return this.state === 'done' },

        init() {
            // Si ya jugó esta participación (recarga), o pidió menos movimiento, va directo al resultado.
            if (reducedMotion() || this.alreadyPlayed()) {
                this.finish(false)
            }
        },

        alreadyPlayed() {
            try { return sessionStorage.getItem(key) === '1' } catch { return false }
        },

        finish(focus = true) {
            this.state = 'done'
            try { sessionStorage.setItem(key, '1') } catch {}
            if (focus) {
                this.$nextTick(() => this.$root.querySelector('[data-result-heading]')?.focus())
            }
        },
    }
}

/** Tómbola: el bombo gira y sale una bolita (★ si ganó). */
export function tombola(config) {
    return extend(base(config), {

        play() {
            if (this.state !== 'ready') return
            this.state = 'playing'
            setTimeout(() => { this.state = 'ball' }, 2200)
            setTimeout(() => this.finish(), 3400)
        },
    })
}

/**
 * Ruleta: 8 sectores alternados (premio / seguí intentando). Elige al azar un sector
 * del tipo que corresponde al resultado del servidor y gira hasta dejarlo bajo el puntero.
 */
export function ruleta(config) {
    const SECTORS = 8
    const SIZE = 360 / SECTORS

    return extend(base(config), {
        rotation: 0,
        sectors: SECTORS,
        size: SIZE,

        /**
         * Sectores 0 y 4 = premio; el resto, "otra vez". Con 4 de 8 la ruleta sugería un 50 %
         * de probabilidad de ganar (revisión UX). Debe coincidir con games/ruleta.blade.php.
         */
        isWinSector(i) { return i % 4 === 0 },

        /** Ángulo final para que el sector `i` quede arriba, bajo el puntero. Público para los tests. */
        angleFor(i, turns = 6, jitter = 0) {
            return turns * 360 + (360 - (i * SIZE + SIZE / 2)) + jitter
        },

        /** Sector que queda bajo el puntero para una rotación dada. */
        sectorAt(rotation) {
            let pointer = ((360 - (rotation % 360)) + 360) % 360
            return Math.floor(pointer / SIZE) % SECTORS
        },

        play() {
            if (this.state !== 'ready') return
            let candidates = [...Array(SECTORS).keys()].filter(i => this.isWinSector(i) === this.won)
            let target = candidates[Math.floor(Math.random() * candidates.length)]
            let jitter = (Math.random() - 0.5) * SIZE * 0.3 // lejos del borde: el resultado nunca se ve ambiguo
            this.state = 'playing'
            this.rotation = this.angleFor(target, 6, jitter)
        },

        spun() {
            if (this.state === 'playing') this.finish()
        },
    })
}

/** Raspadita: se raspa con el dedo; al descubrir ~45 % se revela. */
export function raspadita(config) {
    let parent = base(config)
    let parentInit = parent.init // extend() muta parent: guardar el init original antes

    return extend(parent, {
        ctx: null,
        drawing: false,
        moves: 0,

        init() {
            parentInit.call(this)
            if (this.revealed) return
            this.$nextTick(() => this.paint())
        },

        paint() {
            let canvas = this.$refs.canvas
            let rect = canvas.getBoundingClientRect()
            let ratio = window.devicePixelRatio || 1
            canvas.width = rect.width * ratio
            canvas.height = rect.height * ratio
            let ctx = canvas.getContext('2d')
            ctx.scale(ratio, ratio)
            // La plantilla puede personalizar la capa: --game-foil-1, --game-foil-2, --game-foil-text, --game-font.
            let css = getComputedStyle(canvas)
            let token = (name, fallback) => css.getPropertyValue(name).trim() || fallback
            let edge = token('--game-foil-1', '#a1a1aa')
            let gradient = ctx.createLinearGradient(0, 0, rect.width, rect.height)
            gradient.addColorStop(0, edge)
            gradient.addColorStop(0.5, token('--game-foil-2', '#d4d4d8'))
            gradient.addColorStop(1, edge)
            ctx.fillStyle = gradient
            ctx.fillRect(0, 0, rect.width, rect.height)
            ctx.fillStyle = token('--game-foil-text', '#3f3f46')
            ctx.font = `700 18px ${token('--game-font', 'system-ui, sans-serif')}`
            ctx.textAlign = 'center'
            ctx.fillText('Raspá aquí', rect.width / 2, rect.height / 2 + 6)
            ctx.globalCompositeOperation = 'destination-out'
            this.ctx = ctx
        },

        start(e) {
            if (this.revealed) return
            this.drawing = true
            this.state = 'playing'
            this.scratch(e)
        },

        stop() { this.drawing = false },

        scratch(e) {
            if (!this.drawing || !this.ctx) return
            let rect = this.$refs.canvas.getBoundingClientRect()
            this.ctx.beginPath()
            this.ctx.arc(e.clientX - rect.left, e.clientY - rect.top, 22, 0, Math.PI * 2)
            this.ctx.fill()
            if (++this.moves % 8 === 0 && this.cleared() >= 0.45) {
                this.drawing = false
                this.finish()
            }
        },

        /** Fracción raspada, muestreando un píxel de cada 16. */
        cleared() {
            let { width, height } = this.$refs.canvas
            let data = this.ctx.getImageData(0, 0, width, height).data
            let clear = 0, total = 0
            for (let i = 3; i < data.length; i += 64) {
                total++
                if (data[i] === 0) clear++
            }
            return total ? clear / total : 0
        },
    })
}

export function registerGames(Alpine) {
    Alpine.data('tombola', tombola)
    Alpine.data('ruleta', ruleta)
    Alpine.data('raspadita', raspadita)
}
