# Plataforma de campañas promocionales

SaaS multi-marca para promociones de consumo: la persona compra un producto, activa su
participación desde el celular (código del empaque **o** factura con foto) y gana según
las reglas de la campaña. La marca administra todo desde un panel.

Idioma del producto: **español de Costa Rica** (voseo en la interfaz pública: "ingresá", "ganaste").
Código, nombres de clases y columnas: en inglés. Comentarios: en español.

## Stack

- Laravel (última estable) + PHP 8.3+
- **Filament v5** para el panel `/admin` (tenant = `Brand`)
- **MySQL 8** en producción (utf8mb4; SQLite en dev/tests). Redis para colas y caché. La suite completa y la concurrencia
  corren en MySQL en CI; el test de concurrencia también acepta PostgreSQL (`CONCURRENCY_DB_CONNECTION=pgsql`).
- Landing pública: Blade + Tailwind (Vite). Livewire está disponible (viene con Filament).

## Comandos

```bash
composer run dev                       # server + queue + vite
php artisan test                       # siempre antes de dar algo por terminado
npm run test:js                        # lógica de los juegos (node --test)
composer test:concurrency              # concurrencia real (MySQL o PostgreSQL, CONCURRENCY_DB_*)
php artisan test --filter=Invoice      # un grupo
php artisan migrate:fresh --seed --seeder=DemoCampaignSeeder
php artisan queue:work                 # generación de lotes de códigos
```

Primer usuario en producción: `php artisan promos:admin` (pide correo, nombre, marca y contraseña oculta;
`--brand-user` para un usuario de una sola marca). Nunca correr `migrate:fresh` ni el seeder demo en producción.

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
    Campaigns/             ← PublishCampaignTerms, GenerateWinningMoments, CreateCodeBatch (panel)
    Awards/                ← ValidateAward, DeliverAward (panel)
  Filament/                ← panel: Resources (Campaigns, Invoices, Awards), Exports, Widgets
  Policies/                ← segunda barrera de tenancy (User::canAccessBrand)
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
   **Orden de locks:** participante → fuente (código/factura) → cupo → premio. Respetarlo en toda Action nueva (otro orden produjo deadlocks). Verificado con `composer test:concurrency` en MySQL y PostgreSQL.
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
Stack verificado: Laravel 13 + Filament v5.12. El kit original está en `docs/kit/`.

**Fase 1 (panel) terminada.** Recorrida en el navegador: crear campaña, bases, premio, planificar semana, lote + CSV,
participar desde la landing, revisar facturas, validar/entregar, sorteo, momentos, exportar.

Panel (`app/Filament`):
- `CampaignResource` (slug `campanas`): formulario en pestañas (General, Reglas, Landing, Preguntas) combinadas con los
  relation managers: Bases, Premios, Cupos (solo `instant_win`), Momentos ganadores (solo `winning_moments`), Lotes de códigos
  (solo `printed_code`), Sorteos (solo `scheduled_draw`), Participantes y Participaciones (solo lectura + Exporter nativo).
  Acción de página **Ejecutar sorteo**. Fechas en la zona horaria de la campaña; probabilidad en % (se guarda decimal).
- `InvoiceResource` (`facturas`): cola de revisión; foto por `admin.invoices.photo` (URL firmada + auth + policy).
- `AwardResource` (`premios-asignados`): Validar → Entregar.
- Widget `TodayOverview` ← `App\Support\BrandDashboardStats`.

Actions nuevas: `Campaigns\PublishCampaignTerms`, `Campaigns\GenerateWinningMoments`, `Campaigns\CreateCodeBatch`,
`Awards\ValidateAward`, `Awards\DeliverAward` (no entrega si la factura no está aprobada). `ReviewInvoice` solo revisa
facturas pendientes; `ExecuteDraw` verifica stock con la fila bloqueada.

Tenancy y permisos:
- `Invoice::brand()` / `Award::brand()` son `hasOneThrough` vía campaña: Filament filtra con `whereHas('brand')` sin código extra.
  El scope de tenancy también aplica a consultas de esos modelos durante requests del panel (por diseño).
- Policies (`app/Policies`) como segunda barrera: `User::canAccessBrand()`. Nunca se borran en duro campañas, facturas ni
  comprobantes; una campaña solo se archiva si no tiene participaciones.
- Super admin: entra a todas las marcas con el selector (no hay vista global).
- Tests: `tests/Feature/Admin/BrandIsolationTest.php`.

**Fase 2 (comunicación y reportes) terminada.**
- Correos: eventos `PrizeWon` (emitido en `CreateAward`, cubre las 3 modalidades) e `InvoiceRejected` (en `ReviewInvoice::reject`),
  ambos `ShouldDispatchAfterCommit` → listeners en cola → `PrizeWonMail` (adjunta `VoucherPdf`) e `InvoiceRejectedMail`.
  En dev `MAIL_MAILER=log`: los correos quedan en `storage/logs/laravel.log`. En producción configurar SMTP/SES.
- PDF: `barryvdh/laravel-dompdf` (PHP puro). Vista `resources/views/pdf/voucher.blade.php`; descarga desde Premios asignados.
- Landing: bloques del Builder en `resources/views/landing/blocks/{hero,how_it_works,prizes,cta}.blade.php`.
  Tras agregar clases de Tailwind a vistas nuevas: `npm run build`.
- Dashboard: `TodayOverview`, `ActivationsChart`, `AwardsVsQuotaChart`, `FailedAttemptsByIp` ← `BrandDashboardStats`.
- Exportes: participantes, participaciones, ganadores (`AwardExporter`) y bitácora (relation manager Bitácora).
- Tests: `Mail::fake()` por defecto en `tests/TestCase.php` (evita renderizar PDFs); `WinnerNotificationsTest` prueba el contenido real.

**Fase 3 (juego) terminada.**
- Vista de resultado: `landing/result.blade.php` monta `landing/games/{tombola,ruleta,raspadita}.blade.php` según
  `campaigns.game_type` (desconocido → tómbola). El resultado llega del servidor (`result: 'won'|'lost'`); el JS solo anima.
  La tarjeta de resultado está en el HTML desde el principio (oculta con CSS hasta terminar el juego): no hay nada que
  "adivinar" en el frontend porque ya está decidido y guardado.
- JS: `resources/js/games.js` (componentes Alpine) + `resources/js/landing.js` (entry de Vite). Dependencia `alpinejs`
  (~15 KB gz; la landing no carga Livewire). Para componer componentes usar `extend()` (conserva getters), no el spread.
- Sin JS → se ve el resultado directo. `prefers-reduced-motion` o recarga de la página → resultado directo (sessionStorage).
  Sorteo pendiente → sin juego.
- Vista previa: `/c/{slug}/vista-previa-juego/{gana|pierde}?juego=ruleta` (auth + policy; no crea nada). Acceso desde el
  panel: acción "Vista previa del juego" en la campaña.
- Tests: `tests/Feature/GameTest.php` y `npm run test:js` (`node --test`, sin dependencias) para la lógica de la ruleta.

**Fase 4 (endurecimiento) terminada.**
- Captcha: Cloudflare Turnstile en registro y participación (`App\Support\Turnstile`, `TURNSTILE_*`). Sin claves = apagado.
  Falla cerrado si Cloudflare no responde. Claves de prueba oficiales: site `1x00000000000000000000AA`, secret
  `1x0000000000000000000000000000000AA` (pasa) / `2x0000000000000000000000000000000AA` (falla).
- Concurrencia real: `tests/Concurrency` (N procesos con largada común) contra MySQL o PostgreSQL; `composer test:concurrency`
  con `CONCURRENCY_DB_*` (base descartable). En CI corre en MySQL 8. Encontró y se corrigieron: deadlock de la misma
  persona en paralelo, factura duplicada en paralelo → 500, misma foto en paralelo (índice único `photo_hash`) y, solo en
  MySQL, deadlock por bloqueos de huecos del `FOR UPDATE` sobre una factura inexistente (la unicidad la dan los índices).
- MySQL (REPEATABLE READ): no usar `lockForUpdate()` para "comprobar que algo NO existe" (toma bloqueos de huecos y produce
  deadlocks); la unicidad se garantiza con índices únicos + capturar `UniqueConstraintViolationException`.
- Dominio propio: `campaigns.custom_domain` + middleware `ServeCampaignDomain`. Despliegue (DNS + Caddy on-demand TLS
  con `/tls/allowed`): `docs/deploy/dominios-propios.md`. Usar `$campaign->publicUrl()` para enlaces públicos.
- OCR: `InvoiceOcr` (`OCR_DRIVER=none|tesseract`), `InvoiceTextParser`, `Actions/Invoices/AnalyzeInvoice` (solo sugiere) y
  `FillInvoiceFromOcr` (solo campos vacíos, a pedido). Requiere `tesseract-ocr tesseract-ocr-spa` (+ `poppler-utils` para PDF).
- `lang/es/validation.php`: mensajes de validación en español (landing y panel).
- `phpunit.xml` fuerza OCR y captcha apagados en los tests.

**Plantillas de landing (diseño).** Cada campaña elige una plantilla (`campaigns.template`) y la adapta, o arma desde cero con «Libre».
- Plantillas: `libre`, `fiesta`, `fresco`, `premium`, `semillas` (a la medida de Semillas Saludables: verde #009844,
  amarillo #ffb200, crema, par tipográfico `natural` = Poppins + Quicksand, tarro de maní en SVG; en un `<svg>` que usa
  un `<symbol>` el viewBox externo debe empezar en 0 0) en `resources/views/landing/templates/{clave}/` (`template.php` con tema
  y contenido de ejemplo, `layout.blade.php`, `blocks/*`) + `resources/css/landing/{clave}.css` (importa `base.css`, el
  contrato de clases `lp-*`). Si una plantilla no redefine un bloque se usa el de `libre`.
- `App\Landing`: `TemplateRegistry`, `Theme` (tokens de la plantilla + lo que elige la marca, validado; texto sobre colores
  por contraste WCAG; `--lp-surface`, `--lp-danger`, `color-scheme` según el fondo), `PageBlocks` (formulario y FAQ siempre
  presentes), `SampleCampaign` (datos de ejemplo en memoria; `?imagenes=1` agrega fotos de `resources/landing-sample`).
- Lo FUNCIONAL es compartido y no vive en las plantillas: `partials/participate-form` (registro/participación, errores
  accesibles, captcha), `custom-fields`, `result-card`, juegos. Las plantillas solo estilizan.
- Textos de ejemplo: marcadores `{campaign}`, `{brand}`, `{accion}`, `{Accion}`, `{fuente}`, `{fuentes}` (según el método).
- Vistas previas (auth): `/plantillas/{clave}/vista-previa/{inicio|participar|factura|gana|pierde|bases}` (admite
  `?primary=&secondary=&bg=&text=&font=&radius=&imagenes=1`) y `/c/{slug}/vista-previa/{pantalla}?plantilla=`.
- Miniaturas del panel: `node scripts/landing-thumbnails.cjs libre fiesta fresco premium semillas` (con la app corriendo).
- Al agregar clases de Tailwind o CSS: `npm run build`. Tests: `tests/Feature/LandingTemplatesTest.php` recorre todas las
  pantallas de cada plantilla.

**Diseñador de landing (en curso).** `Pages\DesignLanding` (`/campanas/{slug}/disenar`): formulario de diseño a la
izquierda (`CampaignForm::landingComponents()`) y vista previa en vivo a la derecha (iframe doble, celular/tablet/computadora
a escala). Cada render de Livewire guarda el estado sin guardar en caché (`App\Landing\LandingDraft`, por usuario y
campaña) y la vista previa lo superpone en memoria (`?borrador=1&embed=1`). Lo público cambia solo al guardar.
En `embed` la landing no envía formularios ni navega. Imágenes de la landing: siempre `App\Landing\Media::url()` (acepta
rutas del disco `public` y URLs temporales de subidas sin guardar). Al crear la campaña se usa la pestaña Diseño clásica.
La vista previa se actualiza porque el formulario compara su estado cada 500 ms en el navegador y hace `$wire.$commit()`
si cambió (`$wire.$watch` no detecta cambios anidados del Builder y los selects/botones de Filament no disparan `change`).
**Sección con columnas** (bloque `columns`): fila de 1 a 4 columnas con elementos (título, texto, botón, imagen, video,
emoji, espacio), grilla de 9 posiciones, fondo color/imagen con oscurecido, alto, ancho (centrado o borde a borde),
ocultar por pantalla. `App\Landing\ColumnsSection` valida todo (listas cerradas; botones solo `#participar`, bases o
http(s); video solo YouTube/Vimeo armando la URL desde el id) y la vista `libre/blocks/columns` la comparten las 4
plantillas. Estilos en `base.css` (`.lp-cols*`, `.lp-el*`): requiere `npm run build`.
**Clic para editar:** en `embed`, `show.blade.php` pone antes de cada bloque un `<template data-lp-block="{índice en content}">`
(vacío si el bloque se agrega solo: formulario/FAQ); `partials/head` resalta al pasar el mouse y al tocar envía
`postMessage({type:'lp-designer-select', index})` al panel, que abre y resalta el ítem del Builder (`[x-sortable-item]`).
`PageBlocks` guarda `source` (índice) y omite bloques con `hidden` (toggle «Ocultar esta sección»; el formulario no se oculta).
Secciones, columnas y elementos se pueden duplicar (`cloneable()`).
**Estilo por sección** (`data.style` de cada bloque menos `columns`, panel «Estilo de la sección»): fondo color/imagen con
oscurecido, tono del texto, ancho del fondo (borde a borde o caja), espacio arriba/abajo y ocultar en celular/computadora
(el formulario no se oculta). `App\Landing\SectionStyle` valida (listas cerradas) y `show.blade.php` envuelve la sección
SOLO si hay algo elegido, en un `div.lp-main.lp-styled` (con `lp-main` siguen aplicando las reglas de ancho de la plantilla).
Fondo y tono comparten código con columnas (`Concerns\HasSectionBackground`). Con tono forzado, las tarjetas vuelven al
color de la página (`--lp-text-page`; lista en `base.css`): si una plantilla nueva tiene tarjetas o etiquetas propias,
agregarlas ahí.
**Bloques con listas:** `gallery` (fotos con texto alternativo y pie; cuadrícula 2-4 columnas o carrusel con scroll-snap,
sin JS), `logos` (comercios/aliados; imagen o nombre, enlace opcional, en gris opcional) y `social` (Facebook, Instagram,
TikTok, YouTube, X, WhatsApp, sitio web; íconos SVG propios en `partials/social-icon`). `App\Landing\ExtraBlocks` valida:
enlaces solo http(s) (`www.x.com` → https), WhatsApp acepta un número (8 dígitos → +506 → `wa.me`). Vistas compartidas en
`libre/blocks`; el encabezado sale de `$tpl->partialView('section-head')` (cada plantilla tiene el suyo en
`templates/{clave}/partials/`) y `$tpl->sectionClass` (clave `sectionClass` en `template.php`) da el ancho de la plantilla.
Los logos no usan `loading="lazy"`: sin ancho propio (SVG), el navegador no llegaba a cargarlos en celular.
**Textos editables:** ningún texto visible queda fijo en las plantillas. `App\Landing\Texts` (catálogo + resolución):
textos generales (encabezado/pie, registro, participación, resultado, fechas y cuenta regresiva, juego, página de bases)
en `branding.texts.{clave}` (panel «Textos de la página» del diseñador); textos de una sección (etiquetas, lemas, notas,
consejos) en `content[i].data.texts.{clave}` (panel «Textos de la sección», según `Texts::BLOCK`). Vacío = el de la
plantilla. En las vistas: `$tx('clave')` o `$tx('kicker', 'Premios', $data)` (lo comparte el composer de
`AppServiceProvider`); listas con `$tx->lines()`. Marcadores `{marca}`, `{campaña}`, `{fuente}`, `{fuentes}` y los que
pase la vista (`{nombre}`, `{fecha}`, `{inicio}`, `{fin}`). Siempre escapados; máximo 400 caracteres.
**Regla para plantillas nuevas: todo texto visible va por `$tx`**, nunca literal. Tests: `LandingTextsTest`.
**Texto ↔ campo en el diseñador:** solo en `embed`, `Texts` agrega a cada texto una marca invisible (U+2063 + clave
`p:clave`/`b:clave` en caracteres de ancho cero + U+2064); el script de `partials/head` la quita y pone `data-lp-text`.
Al enfocar/pasar sobre un campo, el panel envía `lp-designer-highlight` (cambia de pantalla con `screenFor()` si hace
falta; el iframe salta la animación del juego si el texto está oculto) y el iframe responde `lp-designer-text-found`.
Tocar un texto en la vista previa envía `lp-designer-text-select` → el panel expande secciones y enfoca el campo.
La página pública nunca lleva marcas.
Próximos pasos posibles: clic en la vista previa para editar un elemento suelto de columnas, ventana ampliada de la galería.

**Marcas y usuarios (panel).** Ya no hace falta la consola salvo para el primer super admin (`promos:admin`).
- Rol por marca en `brand_user.role` (`App\Enums\BrandRole`): `admin` (edita la marca y sus usuarios) o `member`
  (campañas, facturas, premios, reportes). La migración dejó como `admin` a los usuarios que ya existían; `promos:admin
  --brand-user` también crea admin. `User::brandRole()` / `User::canManageBrand()` (super admin siempre puede).
- Selector de marcas: «Nueva marca» (`App\Filament\Tenancy\RegisterBrand`, solo super admin; un super admin sin marcas
  llega ahí) y «Datos de la marca» (`EditBrandProfile`: nombre, razón social, logo; el slug no cambia). `BrandPolicy`.
  «Mi perfil» (`->profile()`): nombre, correo, contraseña propios. Contraseñas: mínimo 10 (`Password::defaults`).
- `BrandUserResource` (`usuarios`, solo admins): agregar (correo existente → solo se le da acceso; nuevo → nombre y
  contraseña), editar rol, quitar de la marca (nunca se borra la cuenta). Nombre/contraseña de otro usuario solo si su
  cuenta es únicamente de esta marca (`UpdateBrandUser::canEditAccount`). Siempre queda al menos un administrador.
- Actions en `app/Actions/Brands` (`CreateBrand`, `UpdateBrand`, `AddBrandUser`, `UpdateBrandUser`, `RemoveBrandUser`);
  autorizan con la policy y bloquean la fila de la marca. Tests: `tests/Feature/Admin/BrandUsersTest.php`.
- `BrandUserResource` tiene `$isScopedToTenant = false` y filtra a mano: el scope de Filament sobre `User` sería GLOBAL
  en las requests del panel (no encontraría cuentas de otras marcas por correo) y adjuntaría todo usuario creado.

Gotchas de Filament v5 aprendidos:
- Vistas propias dentro del panel: el panel no compila utilidades de Tailwind nuevas; usar CSS propio en la vista.
- En una página de Livewire, para reaccionar a cada cambio usar el hook `rendering()`; en `dehydrate()` los eventos
  despachados ya no salen.
- Los closures reciben dependencias **por nombre**: `fn (Builder $query)`, `$record`, `$data`, `$get`… Con otro nombre
  (`$q`, `$r`) Filament no lo reconoce y el contenedor inyecta una instancia vacía.
- Exportaciones: necesitan `php artisan queue:work` y las notificaciones de base de datos del panel.
- Las exportaciones corren en la cola, **fuera del panel**: el scope global de tenancy no aplica ahí. Si un Exporter sale de
  un recurso top-level (no de un relation manager), agregar el filtro de marca explícito con `->modifyQueryUsing()`.

## Roadmap

### Fase 1 — Panel Filament ✔
Ver «Estado actual».

### Fase 2 — Comunicación y reportes ✔
Ver «Estado actual». Pendiente menor: los correos no son idempotentes (un reintento del listener puede reenviar).

### Fase 3 — Juego ✔
Ver «Estado actual». Ideas a futuro: sonido opcional, confeti al ganar, más sectores/colores configurables en la ruleta.

### Fase 4 — Endurecimiento ✔
Ver «Estado actual». Pendientes conocidos:
- `ReviewInvoice::reject()` bloquea premio antes que cupo (orden inverso a `PrizeAllocator`): un rechazo simultáneo a una
  activación podría dar deadlock (PostgreSQL lo detecta y aborta uno; el rechazo no reintenta). Riesgo bajo; no tocado.
- Correos no idempotentes ante reintentos del listener.
- OCR en la nube (más preciso con fotos malas) como driver alternativo, si se acepta enviar las fotos a un tercero.
- Pre-llenado del formulario de la landing a partir de la foto (hoy el pre-llenado es en el panel).

## Escala

- `ExecuteDraw` carga ids en memoria: suficiente hasta ~2M participaciones. Más allá, ordenar en BD por `hash` precalculado.
- `GenerateCodeBatch` inserta por bloques de 1000 con `insertOrIgnore`; para lotes de millones, correrlo en cola dedicada.
- Índices pensados para: búsqueda de código, cupo del día, momento abierto más antiguo, bitácora por IP.

## Convenciones

- Toda Action nueva lleva test en `tests/Feature`. Helpers en `tests/Support/BuildsCampaigns.php`.
- Enums para todo estado; implementan `HasLabel`/`HasColor` de Filament.
- Mensajes al participante: centralizados en `RedemptionException::messageFor()`.
- No agregar dependencias sin justificar.
