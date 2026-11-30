# Plataforma de campañas promocionales

SaaS multi-marca para promociones de consumo: la persona compra un producto, activa su
participación desde el celular (código del empaque **o** factura con foto) y gana según
las reglas de la campaña. La marca administra todo desde un panel.

Idioma del producto: **español de Costa Rica** (voseo en la interfaz pública: "ingresá", "ganaste").
Código, nombres de clases y columnas: en inglés. Comentarios: en español.

## Stack

- Laravel (última estable) + PHP 8.3+
- **Filament v5** para el panel `/admin` (tenant = `Brand`)
- PostgreSQL en producción (SQLite en dev/tests). Redis para colas y caché.
- Landing pública: Blade + Tailwind (Vite). Livewire está disponible (viene con Filament).

## Comandos

```bash
composer run dev                       # server + queue + vite
php artisan test                       # siempre antes de dar algo por terminado
php artisan test --filter=Invoice      # un grupo
php artisan migrate:fresh --seed --seeder=DemoCampaignSeeder
php artisan queue:work                 # generación de lotes de códigos
```

Datos demo: panel `admin@promos.test` / `password`; landings `/c/tortillas-demo`
(códigos `DEMO000001`…`DEMO000050`) y `/c/tortillas-factura`.

## Glosario del dominio

| Término | Modelo | Qué es |
|---|---|---|
| Marca | `Brand` | Cliente. Tenant del panel. |
| Campaña | `Campaign` | Una promoción: fechas, modalidad, método de activación, reglas, contenido del landing. |
| Modalidad | `CampaignMode` | `instant_win` (probabilidad + cupos), `winning_moments`, `scheduled_draw`. |
| Método de activación | `ActivationMethod` | `printed_code` o `invoice`. Uno por campaña. |
| Bases | `CampaignTerm` | Versionadas. El participante queda ligado a la versión que aceptó. |
| Premio | `Prize` | Con `total_quantity` (tope global) y `awarded_count`. |
| Cupo | `PrizeQuota` | Máximo de premios por **día** (y franja horaria opcional). El "máximo semanal" se reparte en cupos diarios con `PlanWeeklyQuotas`. |
| Momento ganador | `WinningMoment` | Fecha/hora; la primera participación válida después gana. |
| Lote / Código | `CodeBatch` / `Code` | Códigos únicos generados por la plataforma (`GenerateCodeBatch`, exporta CSV). |
| Factura | `Invoice` | Número + foto. Estado `pending/approved/rejected`. |
| Participante | `Participant` | Único por (campaña, identificación). |
| Participación | `Entry` | Un código activado o una factura registrada. Guarda resultado y datos de auditoría (`roll`, `roll_threshold`, `loss_reason`). |
| Premio asignado | `Award` | Comprobante (`voucher_code`) y estado de entrega. |
| Sorteo | `Draw` / `DrawResult` | Con semilla guardada → reproducible. |
| Intento | `RedemptionAttempt` | Bitácora de TODO intento (válido o no). Antifraude. |

## Arquitectura

```
app/
  Actions/
    Participation/
      RecordEntry.php      ← NÚCLEO común: lock participante, límites, decidir premio, crear Entry/Award
      RedeemCode.php       ← Método 1: código impreso
      SubmitInvoice.php    ← Método 2: número + foto de factura
      ReviewInvoice.php    ← aprobar / rechazar (rechazo libera el premio)
      AttemptLogger.php
    CreateAward.php
    ExecuteDraw.php        ← sorteo auditable (HMAC con semilla)
    PlanWeeklyQuotas.php   ← tope semanal → cupos diarios
    RegisterParticipant.php
  Services/PrizeAllocator.php   ← decide ganar/perder según modalidad (con locks)
  Support/CustomFields.php      ← preguntas personalizadas
  Support/CodeFormat.php        ← alfabeto sin caracteres ambiguos, normalización
  Jobs/GenerateCodeBatch.php
  Http/Controllers/CampaignLandingController.php
```

Regla: **los controladores y los recursos de Filament no contienen lógica de premios.**
Siempre llaman a las Actions. Si una pantalla necesita una operación nueva, se crea una Action.

## Invariantes (no romper)

1. **Un código o una factura = una participación.** Garantizado por índices únicos (`entries.code_id`, `entries.invoice_id`, `invoices (campaign_id, invoice_number)`) y por `lockForUpdate`.
2. **Nunca se entregan más premios que `prizes.total_quantity` ni más que el cupo del día.** Todo incremento de `awarded_count` ocurre dentro de una transacción con la fila bloqueada, y se re-verifica después del lock (ver `PrizeAllocator`). No usar `increment()` sin lock en ningún otro lugar.
3. **El resultado se decide en el servidor** al activar. La animación del juego (tómbola, ruleta, raspadita) solo presenta un resultado ya guardado. Nunca decidir en el frontend.
4. **Toda decisión es auditable:** `entries.roll`, `roll_threshold`, `loss_reason`, `draws.seed`, `redemption_attempts`. No borrar ni sobrescribir estos datos; anular = cambiar estado.
5. **Consentimientos separados:** aceptación de bases (obligatoria, versionada) ≠ autorización de publicidad (opcional, con fecha).
6. **Zona horaria:** BD en UTC. Toda regla de "día" o "franja" usa `$campaign->localNow()` (por defecto `America/Costa_Rica`).
7. Un tope de premios **no garantiza** que se entreguen todos (lo dice la propuesta). No "forzar" premios al final del día salvo que la campaña tenga una regla explícita para premios restantes.

## Métodos de activación

**Código impreso** (`RedeemCode`): alfabeto de 31 símbolos sin 0/O/1/I/L, 10 caracteres por defecto. La entrada del usuario se normaliza (mayúsculas, sin espacios ni guiones).

**Factura** (`SubmitInvoice`): número + foto (jpg/png/webp/heic/pdf, máx. 8 MB, disco `local` privado).
- El resultado se decide **al momento**; la factura queda `pending`.
- Un premio ganado con factura **no se puede entregar** hasta que la factura esté `approved`.
- `ReviewInvoice::reject()` anula la participación, marca el Award `rejected`, devuelve el premio al inventario y, en momentos ganadores, reabre el momento.
- Antifraude: número único por campaña (normalizado) + `photo_hash` (sha256) para detectar la misma foto con otro número.
- Reglas opcionales en `campaigns.invoice_rules`: `min_amount`, `purchase_from`, `purchase_to`, `allowed_stores[]`.

Para agregar un método nuevo: case en `ActivationMethod`, columna fuente en `entries`, Action en `Participation/` que valide/bloquee la fuente y llame a `RecordEntry`.

## Preguntas personalizadas

`campaigns.custom_fields` = arreglo de `{key, label, type, options[], required, help, scope}`.
- `type`: `text, textarea, number, email, date, select, radio, checkboxes, boolean`
- `scope`: `registration` (una vez → `participants.answers`) o `entry` (cada participación → `entries.answers`)
- Validación y filtrado de claves en `CustomFields::validate()`. La vista `landing/partials/custom-fields.blade.php` las renderiza.

## Estado actual

Hecho: esquema completo, modelos, motor (3 modalidades × 2 métodos), sorteo, planificador de cupos, generación de códigos, preguntas personalizadas, landing funcional sin juego, seeder demo, tests de dominio.

Base verificada (Etapa 0): Laravel 13 + Filament v5.12, migraciones + seeder demo OK, `php artisan test` en verde,
landing probada en el navegador (registro, código, factura) y login al panel. El kit original está en `docs/kit/`.

## Roadmap

### Fase 1 — Panel Filament (siguiente)
Usar los generadores (`php artisan make:filament-resource`, `make:filament-relation-manager`) y luego ajustar.

- `CampaignResource` (top-level, tenant-scoped por `brand_id`). Formulario en pestañas:
  - **General:** nombre, slug, estado, fechas, zona horaria, modalidad, método de activación, `game_type`.
  - **Reglas:** probabilidad (mostrar como %), límites por persona, `draw_at` (visible solo en `scheduled_draw`), días para reclamar, política de premios no entregados, `invoice_rules` (visible solo en `invoice`).
  - **Landing:** `branding` (logo, hero, colores con ColorPicker), `faq` (Repeater), `claim_instructions`, `content` (Builder con bloques: hero, cómo participar, premios, CTA).
  - **Preguntas:** `custom_fields` con Repeater (key autogenerada desde label, select de tipo, opciones visibles solo para select/radio/checkboxes, toggle requerido, select de scope).
  - **Bases:** relation manager de `CampaignTerm` con RichEditor; acción "Publicar nueva versión".
- Relation managers en Campaign: Premios, Cupos (con acción **"Planificar semana"** → `PlanWeeklyQuotas` con un formulario por día de la semana), Momentos ganadores (acción "Generar N momentos aleatorios entre fechas"), Lotes de códigos (crear → despacha `GenerateCodeBatch`; acción descargar CSV), Participantes (solo lectura + exportar), Participaciones (solo lectura, filtros por resultado/fecha/método).
- `InvoiceResource` (cola de revisión): filtro por defecto `pending` + ganadoras primero; vista con la foto grande (ruta firmada para el archivo privado); acciones Aprobar / Rechazar (con motivo) → `ReviewInvoice`.
- `AwardResource`: comprobantes, cambiar estado (validar → entregar), bloquear "entregar" si la factura no está aprobada.
- Acción en campaña `scheduled_draw`: **Ejecutar sorteo** → `ExecuteDraw`, mostrar semilla y resultados.
- Tenancy: recursos cuyo modelo no tiene `brand_id` directo (Invoice, Award) deben scopear por `campaign.brand_id`. Revisar la doc de tenancy de Filament v5 y elegir entre `$tenantOwnershipRelationshipName` o un scope en `getEloquentQuery()`.
- Policies: super admin ve todo; usuario de marca solo sus campañas.

### Fase 2 — Comunicación y reportes
- Evento `PrizeWon` → correo al ganador con comprobante (PDF). Correo de factura rechazada.
- Dashboard (widgets): activaciones por día, ganadores vs cupo, premios pendientes de entrega, facturas pendientes, intentos fallidos por IP.
- Exportes a Excel (participantes con `marketing_opt_in`, ganadores, bitácora).
- Renderizar bloques del Builder (`campaigns.content`) en el landing.

### Fase 3 — Juego
- Tómbola animada (Alpine/Livewire) en la vista de resultado. Luego ruleta y raspadita según `game_type`.

### Fase 4 — Endurecimiento
- Turnstile/hCaptcha en registro y activación.
- Test de concurrencia real en PostgreSQL (N procesos activando contra el último cupo).
- OCR opcional de facturas (pre-llenado y sugerencia de aprobación; la decisión sigue siendo humana).
- Dominio propio por campaña.

## Escala

- `ExecuteDraw` carga ids en memoria: suficiente hasta ~2M participaciones. Más allá, ordenar en BD por `hash` precalculado.
- `GenerateCodeBatch` inserta por bloques de 1000 con `insertOrIgnore`; para lotes de millones, correrlo en cola dedicada.
- Índices pensados para: búsqueda de código, cupo del día, momento abierto más antiguo, bitácora por IP.

## Convenciones

- Toda Action nueva lleva test en `tests/Feature`. Helpers en `tests/Support/BuildsCampaigns.php`.
- Enums para todo estado; implementan `HasLabel`/`HasColor` de Filament.
- Mensajes al participante: centralizados en `RedemptionException::messageFor()`.
- No agregar dependencias sin justificar.
