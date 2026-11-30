# Kit: plataforma de campañas promocionales (Laravel + Filament v5)

## Instalar

Requisitos: PHP 8.3+, Composer, Node 20+ (extensiones: pdo_sqlite, intl, gd, zip).

```bash
unzip promos-kit.zip && cd promos-kit
./setup.sh promos        # crea ./promos, instala Filament, copia el kit, migra, siembra y corre tests
cd promos && composer run dev
```

Si preferís hacerlo a mano: `composer create-project laravel/laravel promos`,
`composer require filament/filament:"^5.0" -W`, `php artisan filament:install --panels`,
copiar `overlay/` encima, y seguir los pasos de `setup.sh`.

## Después

Abrí Claude Code dentro de `promos/`. Toda la especificación está en `CLAUDE.md`.
Primer pedido sugerido:

> Corré los tests y corregí lo que falle. Después implementá la Fase 1 de CLAUDE.md (panel Filament).
