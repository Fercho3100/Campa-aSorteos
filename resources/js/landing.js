import Alpine from 'alpinejs'
import { registerGames } from './games'

registerGames(Alpine)
window.Alpine = Alpine
Alpine.start()
