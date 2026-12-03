<?php

namespace App\Landing;

use Illuminate\Support\Facades\Storage;

/**
 * URL de una imagen de la landing (logo, portada, bloque de imagen).
 *
 * Lo guardado es una ruta del disco `public`. En el diseñador, una imagen recién subida
 * y todavía sin guardar llega como URL temporal firmada (ver LandingDraft): se usa tal cual.
 */
final class Media
{
    public static function url(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value) ?: null;
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        if (str_starts_with($value, 'https://') || str_starts_with($value, 'http://') || str_starts_with($value, '/')) {
            return $value;
        }

        return Storage::disk('public')->url($value);
    }
}
