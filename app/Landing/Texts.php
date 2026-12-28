<?php

namespace App\Landing;

use App\Enums\ActivationMethod;
use App\Models\Campaign;

/**
 * Textos editables de la landing. Todo texto que una plantilla dibuja «fijo» pasa por acá:
 * si la marca lo cambió se usa el suyo; si no, el de la plantilla.
 *
 * - Textos generales (formulario, resultado, encabezado/pie, bases…): campaigns.branding.texts.{clave}
 * - Textos de una sección (etiquetas, notas, lemas): content[i].data.texts.{clave}
 *
 * En las vistas: $tx('register_title') o $tx('kicker', 'Premios', $data). Todo sale escapado ({{ }}).
 * Marcadores disponibles: {marca}, {campaña}, {fuente}, {fuentes} y los que la vista pase (p. ej. {nombre}).
 */
final class Texts
{
    public const MAX_LENGTH = 400;

    /** Textos generales: grupo → clave → [etiqueta en el panel, texto por defecto]. */
    public const GLOBAL = [
        'Encabezado y pie' => [
            'header_cta' => ['Botón del encabezado', 'Participar'],
            'float_cta' => ['Botón flotante (celular)', '¡Quiero participar!'],
            'skip_link' => ['Enlace oculto para teclado y lectores de pantalla', 'Ir al formulario'],
            'footer_terms' => ['Enlace a las bases en el pie', 'Bases y condiciones'],
            'footer_note' => ['Nota del pie', 'Promoción válida en Costa Rica. Consultá las bases para ver la mecánica completa.'],
        ],
        'Registro' => [
            'closed' => ['Promoción cerrada', 'La promoción no está activa en este momento.'],
            'register_title' => ['Título', 'Registrate para participar'],
            'register_lead' => ['Texto bajo el título', 'Solo la primera vez. Después ingresás tus {fuentes} directo.'],
            'required_hint' => ['Aviso de campos obligatorios', 'Los campos con * son obligatorios.'],
            'label_name' => ['Campo: nombre', 'Nombre completo'],
            'label_id' => ['Campo: identificación', 'Identificación'],
            'id_hint' => ['Ayuda de la identificación', 'Sin guiones ni espacios.'],
            'label_email' => ['Campo: correo', 'Correo'],
            'label_phone' => ['Campo: teléfono', 'Teléfono'],
            'optional' => ['Marca de campo opcional', '(opcional)'],
            'accept_terms' => ['Casilla de las bases', 'Acepto las bases y condiciones de la promoción.'],
            'read_terms' => ['Enlace a las bases', 'Leer las bases'],
            'marketing' => ['Casilla de publicidad', 'Quiero recibir novedades y promociones de {marca}.'],
            'register_button' => ['Botón', 'Continuar'],
        ],
        'Participación' => [
            'greeting' => ['Saludo', '¡Hola, {nombre}!'],
            'label_code' => ['Campo: código', 'Código del empaque'],
            'code_hint' => ['Ayuda del código', 'Lo encontrás impreso dentro del empaque.'],
            'label_invoice' => ['Campo: número de factura', 'Número de factura'],
            'label_photo' => ['Campo: foto de la factura', 'Foto o PDF de la factura'],
            'photo_button' => ['Botón para elegir la foto', 'Tomar foto o elegir archivo'],
            'photo_hint' => ['Ayuda de la foto', 'Que se lean el número, la fecha y el comercio. Foto (JPG, PNG, HEIC) o PDF, hasta 8 MB.'],
            'invoice_more' => ['Datos opcionales de la factura', 'Agregar fecha, monto y comercio (opcional)'],
            'label_date' => ['Campo: fecha de compra', 'Fecha de compra'],
            'label_amount' => ['Campo: monto', 'Monto (₡)'],
            'label_store' => ['Campo: comercio', 'Comercio'],
            'participate_button' => ['Botón', 'Participar'],
        ],
        'Resultado' => [
            'won_title' => ['Ganó: título', '¡Ganaste!'],
            'won_prize' => ['Ganó: antes del nombre del premio', 'Tu premio:'],
            'won_voucher' => ['Ganó: comprobante', 'Tu comprobante'],
            'copy_button' => ['Ganó: botón copiar', 'Copiar comprobante'],
            'copied' => ['Ganó: al copiar', '¡Copiado!'],
            'won_save' => ['Ganó: aviso', 'Guardá una captura de esta pantalla.'],
            'won_email' => ['Ganó: aviso del correo', 'También te lo enviamos por correo.'],
            'won_invoice' => ['Ganó con factura: aviso', 'Tu premio queda sujeto a la revisión de la factura. Te avisaremos por correo.'],
            'claim_label' => ['Ganó: antes de las instrucciones', 'Cómo reclamarlo:'],
            'pending_title' => ['Sorteo: título', '¡Tu participación quedó registrada!'],
            'pending_text' => ['Sorteo: texto', 'El sorteo se realizará el {fecha}.'],
            'lost_title' => ['No ganó: título', 'Esta vez no ganaste'],
            'lost_text' => ['No ganó: texto', 'Seguí participando con otra compra.'],
            'again_button' => ['Botón para volver a participar', 'Participar de nuevo'],
        ],
        'Fechas, premios y cuenta regresiva' => [
            'dates' => ['Vigencia', 'Del {inicio} al {fin}'],
            'dates_label' => ['Etiqueta de la vigencia', 'Vigencia'],
            'prizes_label' => ['Etiqueta de los premios', 'Premios'],
            'prize_one' => ['Un premio', 'premio'],
            'prize_many' => ['Varios premios', 'premios'],
            'prize_single' => ['Premio de una sola unidad', 'Premio único'],
            'total_suffix' => ['Después del total de premios', 'en total'],
            'cd_days' => ['Cuenta regresiva: días', 'días'],
            'cd_hours' => ['Cuenta regresiva: horas', 'horas'],
            'cd_minutes' => ['Cuenta regresiva: minutos', 'min'],
            'cd_seconds' => ['Cuenta regresiva: segundos', 'seg'],
            'cd_until' => ['Cuenta regresiva sin JavaScript', 'Hasta el {fecha}'],
        ],
        'Juego' => [
            'game_tombola_title' => ['Tómbola: título', '¡Girá la tómbola!'],
            'game_wheel_title' => ['Ruleta: título', '¡Girá la ruleta!'],
            'game_wheel_win' => ['Ruleta: casilla ganadora', '🎁 Premio'],
            'game_wheel_lose' => ['Ruleta: casilla perdedora', 'Otra vez'],
            'game_spin' => ['Botón para girar', 'Girar'],
            'game_spinning' => ['Mientras gira', 'Girando…'],
            'game_scratch_title' => ['Raspadita: título', '¡Raspá y descubrí tu premio!'],
            'game_scratch_win' => ['Raspadita: texto si gana', '🎁 ¡PREMIO!'],
            'game_scratch_lose' => ['Raspadita: texto si no gana', 'Seguí participando'],
            'game_reveal' => ['Raspadita: revelar sin raspar', 'Revelar sin raspar'],
        ],
        'Página de bases' => [
            'terms_title' => ['Título', 'Bases y condiciones'],
            'terms_empty' => ['Sin bases publicadas', 'Las bases aún no han sido publicadas.'],
            'terms_back' => ['Enlace para volver', '← Volver a la promoción'],
        ],
    ];

    /** Textos de cada sección: tipo → clave → [etiqueta, ejemplo]. Vacío = el de la plantilla. */
    public const BLOCK = [
        'hero' => [
            'eyebrow' => ['Etiqueta superior', 'Promoción {marca}'],
            'button' => ['Botón para participar', '¡Quiero participar!'],
            'terms_button' => ['Botón de las bases', 'Ver bases'],
            'top_prize' => ['Etiqueta del premio mayor', 'Premio mayor'],
            'badge' => ['Ilustración: texto destacado', '¡Premios!'],
            'badge_sub' => ['Ilustración: texto secundario', 'en cada bocadito'],
            'tagline' => ['Ilustración: lema', 'Raspá · Girá · Ganá'],
        ],
        'how_it_works' => [
            'kicker' => ['Etiqueta superior', 'Paso a paso'],
        ],
        'participate' => [
            'kicker' => ['Etiqueta superior (antes de registrarse)', 'Paso 1 de 2'],
            'kicker_after' => ['Etiqueta superior (ya registrado)', 'Paso 2 de 2'],
            'aside_title' => ['Título del recuadro lateral', 'Tené tu factura a mano'],
            'aside_title_after' => ['Título del recuadro (ya registrado)', '¡Subí tu factura!'],
            'tips' => ['Consejos (uno por línea)', "Tomale una foto clara a la factura.\nSabés al instante si ganaste."],
            'top_prize' => ['Etiqueta del premio mayor', 'Premio mayor'],
            'privacy' => ['Nota de privacidad', 'Usamos tus datos para gestionar esta promoción.'],
            'terms_link' => ['Enlace a las bases', 'Leer bases y condiciones'],
        ],
        'prizes' => [
            'kicker' => ['Etiqueta superior', 'Premios'],
            'top_prize' => ['Etiqueta del premio mayor', 'Premio mayor'],
        ],
        'faq' => [
            'kicker' => ['Etiqueta superior', 'Dudas'],
            'note' => ['Nota (antes del enlace)', '¿Algo más? Revisá las'],
            'note_link' => ['Enlace de la nota', 'bases y condiciones'],
        ],
        'gallery' => ['kicker' => ['Etiqueta superior', 'Galería']],
        'logos' => ['kicker' => ['Etiqueta superior', 'Dónde comprar']],
        'social' => ['kicker' => ['Etiqueta superior', 'Redes']],
    ];

    /** @var array<string, string> */
    private array $overrides;

    /** Caracteres invisibles para marcar textos en la vista previa del diseñador (ver marker()). */
    private const MARK_START = "\u{2063}";

    private const MARK_END = "\u{2064}";

    private const MARK_DIGITS = ["\u{200B}", "\u{200C}", "\u{200D}", "\u{2060}"];

    /**
     * @param  bool  $marked  Solo dentro del diseñador: cada texto lleva al final una marca invisible
     *                        con su clave, para resaltarlo al editar su campo y abrir el campo al tocarlo.
     */
    public function __construct(private readonly Campaign $campaign, private readonly bool $marked = false)
    {
        $this->overrides = self::clean($campaign->branding['texts'] ?? []);
    }

    public static function for(Campaign $campaign, bool $marked = false): self
    {
        return new self($campaign, $marked);
    }

    /**
     * Marca invisible: U+2063, la clave en base 4 con caracteres de ancho cero (4 por byte), U+2064.
     * El script del diseñador (partials/head) la lee, la quita del texto y anota data-lp-text en el elemento.
     * «p:clave» = texto de la página; «b:clave» = texto de la sección.
     */
    public static function marker(string $id): string
    {
        $out = self::MARK_START;
        foreach (str_split($id) as $char) {
            $byte = ord($char);
            for ($shift = 6; $shift >= 0; $shift -= 2) {
                $out .= self::MARK_DIGITS[($byte >> $shift) & 3];
            }
        }

        return $out.self::MARK_END;
    }

    /** Nombre de cada campo, para la etiqueta que se ve al pasar el mouse en la vista previa. */
    public static function labels(): array
    {
        $labels = [];
        foreach (self::GLOBAL as $group => $fields) {
            foreach ($fields as $key => $field) {
                $labels['p:'.$key] = $field[0].' ('.mb_strtolower($group).')';
            }
        }
        foreach (self::BLOCK as $fields) {
            foreach ($fields as $key => $field) {
                $labels['b:'.$key] ??= $field[0];
            }
        }

        return $labels;
    }

    private function mark(string $text, string $key, ?array $data): string
    {
        return $this->marked ? $text.self::marker(($data === null ? 'p:' : 'b:').$key) : $text;
    }

    /**
     * Texto a mostrar. Con $data (los datos de una sección) busca en data.texts; si no, en los
     * textos generales. Vacío → $default (el de la plantilla) → el del catálogo.
     */
    public function __invoke(string $key, ?string $default = null, ?array $data = null, array $vars = []): string
    {
        $own = $data === null ? ($this->overrides[$key] ?? null) : (self::clean($data['texts'] ?? [])[$key] ?? null);

        return $this->mark($this->fill($own ?? $default ?? self::globalDefault($key) ?? '', $vars), $key, $data);
    }

    /** Lista (p. ej. consejos): una línea por elemento. */
    public function lines(string $key, array $default, ?array $data = null, array $vars = []): array
    {
        $own = $data === null ? ($this->overrides[$key] ?? null) : (self::clean($data['texts'] ?? [])[$key] ?? null);
        $lines = $own === null
            ? $default
            : array_values(array_filter(array_map(fn ($l) => $this->fill(trim($l), $vars), preg_split('/\R/', $own)), 'strlen'));

        return array_map(fn ($line) => $this->mark($line, $key, $data), $lines);
    }

    /** ¿La marca escribió su propio texto? (para decidir si mostrar algo que la plantilla no tiene) */
    public function has(string $key, ?array $data = null): bool
    {
        return $data === null ? isset($this->overrides[$key]) : isset(self::clean($data['texts'] ?? [])[$key]);
    }

    public static function globalDefault(string $key): ?string
    {
        foreach (self::GLOBAL as $fields) {
            if (isset($fields[$key])) {
                return $fields[$key][1];
            }
        }

        return null;
    }

    private function fill(string $text, array $vars): string
    {
        $isCode = $this->campaign->activation_method === ActivationMethod::PrintedCode;

        return strtr($text, [
            '{marca}' => (string) $this->campaign->brand?->name,
            '{campaña}' => (string) $this->campaign->name,
            '{fuente}' => $isCode ? 'código' : 'factura',
            '{fuentes}' => $isCode ? 'códigos' : 'facturas',
            ...collect($vars)->mapWithKeys(fn ($v, $k) => ['{'.$k.'}' => (string) $v])->all(),
        ]);
    }

    /** @return array<string, string> solo textos no vacíos, recortados. */
    private static function clean(mixed $texts): array
    {
        if (! is_array($texts)) {
            return [];
        }

        $out = [];
        foreach ($texts as $key => $value) {
            if (is_string($key) && is_string($value) && trim($value) !== '') {
                $out[$key] = mb_substr(trim($value), 0, self::MAX_LENGTH);
            }
        }

        return $out;
    }
}
