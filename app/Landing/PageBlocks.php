<?php

namespace App\Landing;

use App\Models\Campaign;

/**
 * Lista final de bloques de una landing.
 *
 * - Sin contenido: portada + premios + formulario (+ preguntas frecuentes).
 * - El formulario de participación siempre aparece: si la marca no ubicó el bloque
 *   "participate", va después de la portada.
 * - Las preguntas frecuentes van donde esté el bloque "faq" o, si no, al final.
 */
final class PageBlocks
{
    public static function for(Campaign $campaign, Template $template): array
    {
        $blocks = collect($campaign->content ?? [])
            ->filter(fn ($b) => is_array($b) && isset($b['type']) && $template->blockView($b['type']))
            ->map(fn ($b) => ['type' => $b['type'], 'data' => $b['data'] ?? []])
            ->values();

        if ($blocks->isEmpty()) {
            $blocks = collect([
                ['type' => 'hero', 'data' => ['title' => $campaign->name]],
                ['type' => 'prizes', 'data' => []],
            ]);
        }

        if (! $blocks->contains('type', 'participate')) {
            $at = $blocks->search(fn ($b) => $b['type'] === 'hero');
            $blocks->splice($at === false ? 0 : $at + 1, 0, [['type' => 'participate', 'data' => []]]);
        }

        if (! empty($campaign->faq) && ! $blocks->contains('type', 'faq')) {
            $blocks->push(['type' => 'faq', 'data' => []]);
        }

        return $blocks->all();
    }
}
