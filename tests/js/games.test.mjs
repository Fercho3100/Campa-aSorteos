// Tests de la lógica de los juegos (sin DOM). Correr con: npm run test:js
import { test } from 'node:test'
import assert from 'node:assert/strict'
import { ruleta } from '../../resources/js/games.js'

test('la ruleta siempre se detiene en un sector del tipo del resultado del servidor', () => {
    for (let result of ['won', 'lost']) {
        let game = ruleta({ result, key: 'k' })
        for (let i = 0; i < 500; i++) {
            game.state = 'ready'
            game.play()
            let sector = game.sectorAt(game.rotation)
            assert.equal(game.isWinSector(sector), result === 'won', `rotación ${game.rotation} → sector ${sector}`)
        }
    }
})

test('angleFor deja el centro del sector bajo el puntero, con o sin desvío', () => {
    let game = ruleta({ result: 'won', key: 'k' })
    for (let i = 0; i < 8; i++) {
        assert.equal(game.sectorAt(game.angleFor(i)), i)
        assert.equal(game.sectorAt(game.angleFor(i, 6, 13)), i)
        assert.equal(game.sectorAt(game.angleFor(i, 6, -13)), i)
    }
})

test('won/revealed son getters vivos (no se congelan al componer el objeto)', () => {
    let game = ruleta({ result: 'lost', key: 'k' })
    assert.equal(game.won, false)
    game.result = 'won'
    assert.equal(game.won, true)
    game.state = 'done'
    assert.equal(game.revealed, true)
})
