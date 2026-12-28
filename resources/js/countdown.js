// Cuenta regresiva de la landing (bloque "countdown").
export function countdown(targetMs) {
    return {
        d: '–', h: '–', m: '–', s: '–',
        init() {
            let tick = () => {
                let left = Math.max(0, targetMs - Date.now())
                let pad = n => String(n).padStart(2, '0')
                this.d = Math.floor(left / 86400000)
                this.h = pad(Math.floor(left / 3600000) % 24)
                this.m = pad(Math.floor(left / 60000) % 60)
                this.s = pad(Math.floor(left / 1000) % 60)
            }
            tick()
            let timer = setInterval(tick, 1000)
            this.$cleanup?.(() => clearInterval(timer))
        },
    }
}
