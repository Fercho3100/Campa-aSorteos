<?php

namespace App\Landing\Concerns;

use App\Landing\Media;
use App\Landing\Theme;

/**
 * Fondo de una sección (color o imagen con oscurecido) y tono del texto. Lo comparten la
 * sección con columnas y el estilo de cualquier sección. Lee de $this->data las claves
 * background (none|color|image), bg_color, bg_image, overlay y text_tone.
 */
trait HasSectionBackground
{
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
     * Tono del texto: "light" (texto claro), "dark" (oscuro) o "inherit" (el de la página).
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
}
