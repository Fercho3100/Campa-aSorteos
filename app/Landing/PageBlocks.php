<?php

namespace App\Landing;

use App\Models\Campaign;

/**
 * Lista final de bloques de una landing.
 *
 * - Sin contenido: portada + premios + formulario (+ preguntas frecuentes).
 * - El formulario de participación siempre aparece: si la marca no ubicó el bloque
 *   "participate", va después de la portada. No se puede ocultar.
 * - Las preguntas frecuentes van donde esté el bloque "faq" o, si no, al final.
 * - Un bloque con data.hidden = true no se muestra (se guarda para usarlo después).
 *
 * Cada bloque lleva `source`: su posición en campaigns.content (null si lo agregó esta
 * clase). El diseñador la usa para abrir la sección que se tocó en la vista previa.
 */
final class PageBlocks
{
    /** Nombres para el diseñador (iguales a los del formulario). */
    public const LABELS = [
        'hero' => 'Portada',
        'countdown' => 'Cuenta regresiva',
        'how_it_works' => 'Cómo participar',
        'participate' => 'Formulario para participar',
        'prizes' => 'Premios',
        'cta' => 'Llamado a la acción',
        'text' => 'Texto',
        'image' => 'Imagen',
        'faq' => 'Preguntas frecuentes',
        'columns' => 'Sección con columnas',
        'gallery' => 'Galería de fotos',
        'logos' => 'Logos',
        'social' => 'Redes sociales',
    ];

    public static function for(Campaign $campaign, Template $template): array
    {
        $content = array_values($campaign->content ?? []);

        $blocks = collect($content)
            ->map(fn ($b, $i) => is_array($b) && isset($b['type']) && $template->blockView($b['type'])
                ? ['type' => $b['type'], 'data' => $b['data'] ?? [], 'source' => $i]
                : null)
            ->filter()
            ->reject(fn ($b) => ($b['data']['hidden'] ?? false) && $b['type'] !== 'participate')
            ->values();

        if ($blocks->isEmpty() && $content === []) {
            $blocks = collect([
                ['type' => 'hero', 'data' => ['title' => $campaign->name], 'source' => null],
                ['type' => 'prizes', 'data' => [], 'source' => null],
            ]);
        }

        if (! $blocks->contains('type', 'participate')) {
            $at = $blocks->search(fn ($b) => $b['type'] === 'hero');
            $blocks->splice($at === false ? 0 : $at + 1, 0, [['type' => 'participate', 'data' => [], 'source' => null]]);
        }

        if (! empty($campaign->faq) && ! $blocks->contains('type', 'faq')) {
            $blocks->push(['type' => 'faq', 'data' => [], 'source' => null]);
        }

        return $blocks->all();
    }
}
