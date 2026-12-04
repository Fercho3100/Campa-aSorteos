// Genera las miniaturas de las plantillas para el selector del panel:
//   public/images/landing-templates/{clave}.png
//
// Uso (con la app corriendo y Playwright disponible):
//   APP=http://127.0.0.1:8000 node scripts/landing-thumbnails.cjs libre fiesta fresco premium
// Credenciales del panel: ADMIN_EMAIL / ADMIN_PASSWORD (por defecto, las del seeder demo).
const { chromium } = require('playwright')
const path = require('path')

const app = process.env.APP || 'http://127.0.0.1:8000'
const keys = process.argv.slice(2)
const out = path.join(__dirname, '..', 'public', 'images', 'landing-templates')

;(async () => {
  // Con proxy (HTTPS_PROXY) para que carguen las tipografías de Bunny Fonts.
  let browser = await chromium.launch(process.env.HTTPS_PROXY ? { proxy: { server: process.env.HTTPS_PROXY, bypass: '127.0.0.1,localhost' } } : {})
  let context = await browser.newContext({ viewport: { width: 390, height: 520 }, deviceScaleFactor: 1.5, ignoreHTTPSErrors: !!process.env.HTTPS_PROXY })
  let page = await context.newPage()
  await page.goto(`${app}/admin/login`)
  await page.fill('input[type=email]', process.env.ADMIN_EMAIL || 'admin@promos.test')
  await page.fill('input[type=password]', process.env.ADMIN_PASSWORD || 'password')
  await page.click('button[type=submit]')
  await page.waitForURL(/admin\/(?!login)/)

  for (let key of keys) {
    await page.goto(`${app}/plantillas/${key}/vista-previa/inicio`, { waitUntil: 'networkidle' })
    await page.evaluate(() => document.fonts.ready)
    await page.emulateMedia({ reducedMotion: 'reduce' })
    await page.screenshot({ path: path.join(out, `${key}.png`) })
    console.log(`✓ ${key}`)
  }

  await browser.close()
})()
