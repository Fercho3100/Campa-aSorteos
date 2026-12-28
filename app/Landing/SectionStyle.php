<?php

namespace App\Landing;

use App\Landing\Concerns\HasSectionBackground;

/**
 * Estilo opcional de cualquier sección de la landing (data.style de cada bloque): fondo de
 * color o imagen, tono del texto, ancho del fondo, espacio arriba/abajo y en qué pantallas
 * se ve. Todo de listas cerradas; la vista solo recibe clases y variables validadas.
 *
 * Sin nada elegido la sección se dibuja exactamente como la define la plantilla (sin envoltorio).
 */
final class SectionStyle
{
    use HasSectionBackground;

    /** null = el espacio de la plantilla. */
    public const PADDINGS = ['auto' => null, 'none' => '0px', 'sm' => '24px', 'md' => '48px', 'lg' => '80px'];

    private function __construct(private readonly array $data, private readonly bool $canHide) {}

    public static function of(string $type, array $blockData): self
    {
        // El formulario para participar no se puede ocultar en ninguna pantalla.
        return new self(is_array($blockData['style'] ?? null) ? $blockData['style'] : [], $type !== 'participate');
    }

    public function padding(): ?string
    {
        return self::PADDINGS[$this->data['padding'] ?? 'auto'] ?? ($this->background() !== 'none' ? self::PADDINGS['md'] : null);
    }

    public function hideOn(): ?string
    {
        return $this->canHide && in_array($this->data['hide_on'] ?? null, ['mobile', 'desktop'], true) ? $this->data['hide_on'] : null;
    }

    public function isBoxed(): bool
    {
        return ($this->data['width'] ?? 'full') === 'boxed';
    }

    /** ¿Hace falta envolver la sección? */
    public function isActive(): bool
    {
        return $this->background() !== 'none' || $this->padding() !== null || $this->hideOn() !== null;
    }

    /**
     * Clases del envoltorio. Lleva también "lp-main" para que las reglas de ancho de cada plantilla
     * (".lp-main > …") sigan aplicando a la sección de adentro.
     */
    public function classes(): string
    {
        $classes = ['lp-main', 'lp-styled'];
        if ($this->background() !== 'none') {
            $classes[] = 'lp-styled-has-bg';
            $classes[] = $this->isBoxed() ? 'lp-styled-boxed' : 'lp-styled-full';
            $classes[] = 'lp-styled-tone-'.$this->tone();
        }
        if ($this->hideOn()) {
            $classes[] = 'lp-hide-'.$this->hideOn();
        }

        return implode(' ', $classes);
    }

    /** Variables CSS. Solo valores validados (hex, medidas de la lista). */
    public function style(): string
    {
        $vars = ['--styled-padding' => $this->padding() ?? '0px'];
        if ($this->background() === 'color') {
            $vars['--styled-bg'] = Theme::hex($this->data['bg_color']);
        }
        if ($this->background() === 'image') {
            $vars['--styled-overlay'] = (string) round($this->overlay() / 100, 2);
        }

        return collect($vars)->map(fn ($value, $key) => "{$key}: {$value}")->implode('; ');
    }
}
