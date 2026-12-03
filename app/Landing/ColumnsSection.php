<?php

namespace App\Landing;

/**
 * Sección con columnas (bloque "columns" de la landing), al estilo de un constructor visual,
 * pero con datos estructurados: nada de HTML libre. Esta clase valida lo que guardó la marca
 * y lo deja listo para la vista (clases y estilos de una lista cerrada).
 *
 * Datos: layout, position (grilla de 9), height, width, padding, background (none|color|image),
 * bg_color, bg_image, overlay, text_tone, gap y columns[] → {elements[]}. Cada elemento:
 * {type, data} con type heading|text|button|image|video|icon|spacer, más align y hide_on.
 */
final class ColumnsSection
{
    /** Distribuciones: fracciones de cada columna (CSS grid). */
    public const LAYOUTS = [
        '1' => ['1fr'],
        '1-1' => ['1fr', '1fr'],
        '2-1' => ['2fr', '1fr'],
        '1-2' => ['1fr', '2fr'],
        '1-1-1' => ['1fr', '1fr', '1fr'],
        '1-2-1' => ['1fr', '2fr', '1fr'],
        '1-1-1-1' => ['1fr', '1fr', '1fr', '1fr'],
    ];

    /** Grilla de 9 posiciones: [vertical, horizontal]. */
    public const POSITIONS = [
        'top-left' => ['start', 'start'], 'top-center' => ['start', 'center'], 'top-right' => ['start', 'end'],
        'center-left' => ['center', 'start'], 'center' => ['center', 'center'], 'center-right' => ['center', 'end'],
        'bottom-left' => ['end', 'start'], 'bottom-center' => ['end', 'center'], 'bottom-right' => ['end', 'end'],
    ];

    public const HEIGHTS = ['auto' => null, 'sm' => '320px', 'md' => '60vh', 'lg' => '85vh'];

    public const PADDINGS = ['none' => '0px', 'sm' => '24px', 'md' => '48px', 'lg' => '80px'];

    public const GAPS = ['sm' => '12px', 'md' => '24px', 'lg' => '40px'];

    public const ELEMENTS = ['heading', 'text', 'button', 'image', 'video', 'icon', 'spacer'];

    public function __construct(private readonly array $data) {}

    public static function make(array $data): self
    {
        return new self($data);
    }

    /** @return array<int, array{elements: array<int, array>}> columnas con sus elementos, ya validadas */
    public function columns(): array
    {
        $count = count($this->fractions());
        $columns = array_values(array_filter($this->data['columns'] ?? [], 'is_array'));
        $out = [];

        for ($i = 0; $i < $count; $i++) {
            $elements = array_values(array_filter(
                array_map(fn ($e) => self::element($e), $columns[$i]['elements'] ?? []),
            ));
            $out[] = ['elements' => $elements];
        }

        return $out;
    }

    public function fractions(): array
    {
        return self::LAYOUTS[$this->data['layout'] ?? '1-1'] ?? self::LAYOUTS['1-1'];
    }

    public function isFullWidth(): bool
    {
        return ($this->data['width'] ?? 'container') === 'full';
    }

    /** Clases de la sección (todas de una lista cerrada). */
    public function classes(): string
    {
        $classes = ['lp-cols'];
        $classes[] = $this->isFullWidth() ? 'lp-cols-full' : 'lp-cols-boxed';
        if ($this->background() !== 'none') {
            $classes[] = 'lp-cols-has-bg';
        }
        $classes[] = 'lp-cols-tone-'.$this->tone();

        return implode(' ', $classes);
    }

    /** Variables CSS de la sección. Solo valores validados (hex, medidas de las listas). */
    public function style(): string
    {
        [$v, $h] = self::POSITIONS[$this->data['position'] ?? 'center'] ?? self::POSITIONS['center'];

        $vars = [
            '--cols-template' => implode(' ', $this->fractions()),
            '--cols-justify' => $v,
            '--cols-align' => $h,
            '--cols-text-align' => ['start' => 'left', 'center' => 'center', 'end' => 'right'][$h],
            '--cols-min-height' => self::HEIGHTS[$this->data['height'] ?? 'auto'] ?? 'auto',
            '--cols-padding' => self::PADDINGS[$this->data['padding'] ?? 'md'] ?? self::PADDINGS['md'],
            '--cols-gap' => self::GAPS[$this->data['gap'] ?? 'md'] ?? self::GAPS['md'],
        ];
        $vars['--cols-min-height'] ??= 'auto';

        if ($this->background() === 'color') {
            $vars['--cols-bg'] = Theme::hex($this->data['bg_color'] ?? null);
        }
        if ($this->background() === 'image') {
            $vars['--cols-overlay'] = (string) round($this->overlay() / 100, 2);
        }

        return collect($vars)->map(fn ($value, $key) => "{$key}: {$value}")->implode('; ');
    }

    public function background(): string
    {
        $type = $this->data['background'] ?? 'none';

        return match (true) {
            $type === 'color' && Theme::hex($this->data['bg_color'] ?? null) => 'color',
            $type === 'image' && Media::url($this->data['bg_image'] ?? null) => 'image',
            default => 'none',
        };
    }

    public function backgroundImage(): ?string
    {
        return $this->background() === 'image' ? Media::url($this->data['bg_image'] ?? null) : null;
    }

    public function overlay(): int
    {
        return max(0, min(85, (int) ($this->data['overlay'] ?? 40)));
    }

    /**
     * Tono del texto: "light" (texto claro) o "dark" (oscuro) o "inherit" (el de la página).
     * En automático se calcula por contraste con el fondo.
     */
    public function tone(): string
    {
        $chosen = $this->data['text_tone'] ?? 'auto';
        if (in_array($chosen, ['light', 'dark'], true)) {
            return $chosen;
        }

        return match ($this->background()) {
            'color' => Theme::readableOn(Theme::hex($this->data['bg_color'])) === '#ffffff' ? 'light' : 'dark',
            'image' => $this->overlay() >= 25 ? 'light' : 'inherit',
            default => 'inherit',
        };
    }

    /** Valida un elemento; devuelve null si está vacío o es de un tipo desconocido. */
    public static function element(mixed $element): ?array
    {
        if (! is_array($element) || ! in_array($element['type'] ?? null, self::ELEMENTS, true)) {
            return null;
        }

        $d = is_array($element['data'] ?? null) ? $element['data'] : [];
        $type = $element['type'];
        $base = [
            'type' => $type,
            'align' => in_array($d['align'] ?? null, ['left', 'center', 'right'], true) ? $d['align'] : null,
            'hide' => in_array($d['hide_on'] ?? null, ['mobile', 'desktop'], true) ? $d['hide_on'] : null,
        ];

        $specific = match ($type) {
            'heading' => filled($d['text'] ?? null) ? [
                'text' => (string) $d['text'],
                'tag' => in_array($d['level'] ?? null, ['h2', 'h3'], true) ? $d['level'] : 'h2',
                'size' => in_array($d['size'] ?? null, ['sm', 'md', 'lg', 'xl'], true) ? $d['size'] : 'md',
            ] : null,
            'text' => filled($d['body'] ?? null) ? [
                'body' => (string) $d['body'],
                'size' => in_array($d['size'] ?? null, ['sm', 'md', 'lg'], true) ? $d['size'] : 'md',
            ] : null,
            'button' => filled($d['label'] ?? null) ? [
                'label' => (string) $d['label'],
                'href' => self::buttonHref($d),
                'external' => ($d['action'] ?? null) === 'url',
                'style' => in_array($d['style'] ?? null, ['primary', 'secondary', 'outline'], true) ? $d['style'] : 'primary',
                'block' => (bool) ($d['full_width'] ?? false),
            ] : null,
            'image' => Media::url($d['image'] ?? null) ? [
                'src' => Media::url($d['image']),
                'alt' => (string) ($d['alt'] ?? ''),
                'rounded' => (bool) ($d['rounded'] ?? true),
            ] : null,
            'video' => ($embed = self::videoEmbed($d['url'] ?? null)) ? ['src' => $embed] : null,
            'icon' => filled($d['icon'] ?? null) ? [
                'icon' => mb_substr((string) $d['icon'], 0, 4),
                'size' => in_array($d['size'] ?? null, ['sm', 'md', 'lg'], true) ? $d['size'] : 'md',
            ] : null,
            'spacer' => ['size' => in_array($d['size'] ?? null, ['sm', 'md', 'lg'], true) ? $d['size'] : 'md'],
        };

        if ($specific === null || ($type === 'button' && $specific['href'] === null)) {
            return null;
        }

        return [...$base, ...$specific];
    }

    /** Destino del botón: el formulario, las bases o una URL http(s). Nada de javascript: ni otros esquemas. */
    private static function buttonHref(array $d): ?string
    {
        return match ($d['action'] ?? 'participate') {
            'terms' => 'bases',
            'url' => is_string($d['url'] ?? null) && preg_match('#^https?://[^\s"\'<>]+$#i', trim($d['url'])) ? trim($d['url']) : null,
            default => '#participar',
        };
    }

    /** Solo YouTube y Vimeo, armando la URL de inserción a partir del id (no se usa la URL tal cual). */
    public static function videoEmbed(?string $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return "https://www.youtube-nocookie.com/embed/{$m[1]}";
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d{6,12})~', $url, $m)) {
            return "https://player.vimeo.com/video/{$m[1]}?dnt=1";
        }

        return null;
    }
}
