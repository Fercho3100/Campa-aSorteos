<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Clave estable de una pregunta personalizada, generada desde su etiqueta. */
final class CustomFieldKey
{
    /**
     * "¿Dónde compraste?" → "donde_compraste". Si ya existe, agrega _2, _3…
     *
     * @param  array<int,string>  $taken  claves ya usadas en la campaña
     */
    public static function fromLabel(string $label, array $taken = []): string
    {
        $base = Str::slug($label, '_') ?: 'pregunta';
        $base = Str::limit($base, 40, '');
        $key = $base;

        for ($i = 2; in_array($key, $taken, true); $i++) {
            $key = "{$base}_{$i}";
        }

        return $key;
    }
}
