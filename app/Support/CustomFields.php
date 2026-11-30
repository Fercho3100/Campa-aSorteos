<?php

namespace App\Support;

use App\Models\Campaign;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Preguntas personalizadas por campaña, además de los datos personales fijos.
 *
 * Se guardan en campaigns.custom_fields como un arreglo de definiciones
 * (el panel de Filament las edita con un Repeater):
 *
 *   [
 *     {"key": "comercio", "label": "¿Dónde compraste?", "type": "select",
 *      "options": ["Walmart", "Más x Menos", "Pulpería"], "required": true, "scope": "entry"},
 *     {"key": "frecuencia", "label": "¿Cada cuánto consumís tortillas?", "type": "radio",
 *      "options": ["Diario", "Semanal", "Ocasional"], "required": false, "scope": "registration"},
 *     {"key": "hijos", "label": "¿Tenés hijos?", "type": "boolean", "scope": "registration"}
 *   ]
 *
 * scope 'registration' → respuestas en participants.answers (una vez por persona)
 * scope 'entry'        → respuestas en entries.answers (en cada código/factura)
 */
final class CustomFields
{
    public const TYPES = ['text', 'textarea', 'number', 'email', 'date', 'select', 'radio', 'checkboxes', 'boolean'];

    public const SCOPES = ['registration', 'entry'];

    /** @return array<int,array<string,mixed>> */
    public static function for(Campaign $campaign, string $scope): array
    {
        return array_values(array_filter(
            $campaign->custom_fields ?? [],
            fn ($f) => ($f['scope'] ?? 'registration') === $scope && in_array($f['type'] ?? null, self::TYPES, true),
        ));
    }

    /** Reglas de validación de Laravel para los campos de un scope. */
    public static function rules(Campaign $campaign, string $scope): array
    {
        $rules = [];

        foreach (self::for($campaign, $scope) as $field) {
            $key = 'answers.'.$field['key'];
            $base = ! empty($field['required']) ? ['required'] : ['nullable'];
            $options = array_values($field['options'] ?? []);

            $rules[$key] = match ($field['type']) {
                'text' => [...$base, 'string', 'max:255'],
                'textarea' => [...$base, 'string', 'max:2000'],
                'number' => [...$base, 'numeric'],
                'email' => [...$base, 'email'],
                'date' => [...$base, 'date'],
                'select', 'radio' => [...$base, Rule::in($options)],
                'checkboxes' => [...$base, 'array'],
                'boolean' => ! empty($field['required']) ? ['accepted'] : ['nullable', 'boolean'],
            };

            if ($field['type'] === 'checkboxes') {
                $rules[$key.'.*'] = [Rule::in($options)];
            }
        }

        return $rules;
    }

    /**
     * Valida y devuelve SOLO las respuestas a preguntas definidas (descarta claves extra).
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public static function validate(Campaign $campaign, string $scope, array $answers): array
    {
        $validated = Validator::make(['answers' => $answers], self::rules($campaign, $scope))->validate();
        $keys = array_column(self::for($campaign, $scope), 'key');

        return array_intersect_key($validated['answers'] ?? [], array_flip($keys));
    }
}
