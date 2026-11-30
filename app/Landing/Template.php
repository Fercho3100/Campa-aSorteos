<?php

namespace App\Landing;

/** Definición de una plantilla (resources/views/landing/templates/{key}/template.php). */
final class Template
{
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly string $description,
        /** Tokens por defecto (ver Theme::OVERRIDABLE). */
        public readonly array $theme,
        /** Contenido de ejemplo (bloques del Builder). Admite {campaign} y {brand}. */
        public readonly array $blocks,
        /** Juego sugerido para la plantilla. */
        public readonly string $game = 'tombola',
    ) {}

    public function layout(): string
    {
        return "landing.templates.{$this->key}.layout";
    }

    /** Vista del bloque en esta plantilla, o la de "libre" si la plantilla no lo redefine. */
    public function blockView(string $type): ?string
    {
        foreach (["landing.templates.{$this->key}.blocks.{$type}", "landing.templates.libre.blocks.{$type}"] as $view) {
            if (view()->exists($view)) {
                return $view;
            }
        }

        return null;
    }

    public function stylesheet(): string
    {
        return "resources/css/landing/{$this->key}.css";
    }

    public function thumbnail(): ?string
    {
        $path = "images/landing-templates/{$this->key}.png";

        return file_exists(public_path($path)) ? asset($path) : null;
    }
}
