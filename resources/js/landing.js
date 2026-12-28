import Alpine from 'alpinejs'
import { registerGames } from './games'
import { countdown } from './countdown'

registerGames(Alpine)
Alpine.data('countdown', countdown)
window.Alpine = Alpine
Alpine.start()
