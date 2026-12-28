<?php

namespace App\Landing;

use App\Models\Campaign;

/**
 * Tokens de diseño de una landing: los valores por defecto los pone la plantilla y la
 * marca puede sobrescribirlos desde el panel (campaigns.branding).
 *
 * Los colores "on_*" (texto sobre un color) se calculan por contraste WCAG: aunque la
 * marca elija un color de botón muy claro u oscuro, el texto siempre se lee.
 */
final class Theme
{
    /** Claves de branding que sobrescriben el tema de la plantilla. */
    public const OVERRIDABLE = ['primary_color', 'secondary_color', 'background_color', 'text_color', 'font_pair', 'radius'];

    public function __construct(public readonly array $tokens) {}

    public static function for(Campaign $campaign, Template $template): self
    {
        // Lo que eligió la marca, solo si es válido (si no, queda el valor de la plantilla).
        $branding = $campaign->branding ?? [];
        $overrides = [];
        foreach (['primary_color', 'secondary_color', 'background_color', 'text_color'] as $k) {
            if ($hex = self::hex($branding[$k] ?? null)) {
                $overrides[$k] = $hex;
            }
        }
        if (isset(config('landing.fonts')[$branding['font_pair'] ?? ''])) {
            $overrides['font_pair'] = $branding['font_pair'];
        }
        if (isset(config('landing.radius')[$branding['radius'] ?? ''])) {
            $overrides['radius'] = $branding['radius'];
        }
        $tokens = [...$template->theme, ...$overrides];

        // Valores seguros si algo viene mal.
        foreach (['primary_color' => '#1d4ed8', 'secondary_color' => '#facc15', 'background_color' => '#fafafa', 'text_color' => '#18181b'] as $k => $default) {
            $tokens[$k] = self::hex($tokens[$k] ?? null) ?? $default;
        }
        $tokens['font_pair'] = isset(config('landing.fonts')[$tokens['font_pair'] ?? '']) ? $tokens['font_pair'] : 'moderna';
        $tokens['radius'] = isset(config('landing.radius')[$tokens['radius'] ?? '']) ? $tokens['radius'] : 'redondeado';

        return new self($tokens);
    }

    /** Variables CSS para el <style> del layout. Valores ya validados (hex / listas cerradas). */
    public function cssVariables(): string
    {
        $t = $this->tokens;
        $font = config('landing.fonts')[$t['font_pair']];
        $vars = [
            '--lp-primary' => $t['primary_color'],
            '--lp-on-primary' => self::readableOn($t['primary_color']),
            '--lp-secondary' => $t['secondary_color'],
            '--lp-on-secondary' => self::readableOn($t['secondary_color']),
            '--lp-bg' => $t['background_color'],
            '--lp-text' => $t['text_color'],
            '--lp-radius' => config('landing.radius')[$t['radius']]['value'],
            '--lp-font-heading' => "'{$font['heading']}', ui-sans-serif, system-ui, sans-serif",
            '--lp-font-body' => "'{$font['body']}', ui-sans-serif, system-ui, sans-serif",
            // Superficie de tarjetas: más clara que el fondo en temas claros; levemente más clara en oscuros.
            '--lp-surface' => $this->isDark()
                ? "color-mix(in srgb, {$t['background_color']} 88%, #ffffff)"
                : "color-mix(in srgb, {$t['background_color']} 40%, #ffffff)",
            'color-scheme' => $this->isDark() ? 'dark' : 'light',
            // Rojo de errores y asteriscos con contraste AA sobre el fondo.
            '--lp-danger' => $this->isDark() ? '#fca5a5' : '#b91c1c',
            // Compatibilidad con games.css (juegos de la vista de resultado).
            '--brand' => $t['primary_color'],
            '--brand-2' => $t['secondary_color'],
        ];

        return collect($vars)->map(fn ($v, $k) => "{$k}: {$v};")->implode(' ');
    }

    public function fontsUrl(): string
    {
        return 'https://fonts.bunny.net/css?family='.config('landing.fonts')[$this->tokens['font_pair']]['family'].'&display=swap';
    }

    /** Fondo oscuro: el texto legible sobre él es blanco (captcha, color-scheme, etc.). */
    public function isDark(): bool
    {
        return self::readableOn($this->tokens['background_color']) === '#ffffff';
    }

    public static function hex(?string $value): ?string
    {
        return is_string($value) && preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($value)) ? strtolower(trim($value)) : null;
    }

    /** Texto oscuro o blanco, el que tenga más contraste sobre $hex. */
    public static function readableOn(string $hex): string
    {
        return self::contrast($hex, '#ffffff') >= self::contrast($hex, '#111827') ? '#ffffff' : '#111827';
    }

    /** Relación de contraste WCAG entre dos colores (1 a 21). */
    public static function contrast(string $a, string $b): float
    {
        [$l1, $l2] = [self::luminance($a), self::luminance($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex);
        }
        $rgb = array_map(fn ($c) => hexdec($c) / 255, str_split($hex, 2));
        $rgb = array_map(fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

        return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    }
}
