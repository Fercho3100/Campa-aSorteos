#!/usr/bin/env bash
# Crea el proyecto Laravel + Filament y aplica el kit de campañas promocionales.
# Uso:  ./setup.sh [carpeta-destino]      (por defecto: promos)
set -euo pipefail

APP="${1:-promos}"
KIT="$(cd "$(dirname "$0")" && pwd)"

echo "▶ Creando Laravel en ./$APP"
composer create-project laravel/laravel "$APP" --no-interaction
cd "$APP"

echo "▶ Instalando Filament v5"
composer require filament/filament:"^5.0" -W --no-interaction
php artisan filament:install --panels --no-interaction

echo "▶ Copiando código del kit"
cp -R "$KIT/overlay/." .

echo "▶ Rutas públicas de campañas"
grep -q "campaigns.php" routes/web.php || printf "\nrequire __DIR__.'/campaigns.php';\n" >> routes/web.php

echo "▶ Multi-marca en el panel (tenant = Brand)"
PANEL=app/Providers/Filament/AdminPanelProvider.php
grep -q "Brand::class" "$PANEL" || perl -0pi -e "s/->login\(\)/->login()\n            ->tenant(\\\\App\\\\Models\\\\Brand::class, slugAttribute: 'slug')/" "$PANEL"

echo "▶ Idioma español y tests con SQLite en memoria"
perl -pi -e 's/^APP_LOCALE=.*/APP_LOCALE=es/; s/^APP_FAKER_LOCALE=.*/APP_FAKER_LOCALE=es_ES/' .env .env.example
perl -pi -e 's/<!--\s*(<env name="DB_CONNECTION" value="sqlite"\/>)\s*-->/$1/; s/<!--\s*(<env name="DB_DATABASE" value=":memory:"\/>)\s*-->/$1/' phpunit.xml

echo "▶ Base de datos de desarrollo"
php artisan migrate --force
php artisan db:seed --class=DemoCampaignSeeder --force
php artisan storage:link || true

echo "▶ Assets"
npm install && npm run build

echo "▶ Tests"
php artisan test

git init -q && git add -A && git commit -qm "Base: Laravel + Filament + motor de campañas promocionales" || true

cat <<MSG

✅ Listo.
   cd $APP && composer run dev
   Panel:    http://localhost:8000/admin   (admin@promos.test / password)
   Landing:  http://localhost:8000/c/tortillas-demo     (códigos DEMO000001…DEMO000050)
             http://localhost:8000/c/tortillas-factura  (número + foto de factura)

   Siguiente: abrí Claude Code en la carpeta y pedile la Fase 1 de CLAUDE.md.
MSG
