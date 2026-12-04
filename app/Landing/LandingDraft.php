<?php

namespace App\Landing;

use App\Models\Campaign;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * Borrador en vivo del diseñador de landing.
 *
 * Mientras la marca edita, el estado del formulario (sin guardar) se deja en caché por
 * usuario y campaña; la vista previa del diseñador lo superpone a la campaña EN MEMORIA.
 * Nunca toca la base de datos: lo público cambia solo al guardar.
 */
final class LandingDraft
{
    /** Campos de la campaña que edita el diseñador. */
    public const FIELDS = ['template', 'branding', 'content', 'faq', 'claim_instructions'];

    private const TTL_HOURS = 8;

    public static function put(User $user, Campaign $campaign, array $state): string
    {
        $draft = self::normalize(array_intersect_key($state, array_flip(self::FIELDS)));
        $version = substr(md5(serialize($draft)), 0, 12);

        Cache::put(self::key($user, $campaign), $draft, now()->addHours(self::TTL_HOURS));

        return $version;
    }

    public static function get(User $user, Campaign $campaign): ?array
    {
        return Cache::get(self::key($user, $campaign));
    }

    /** Superpone el borrador a la campaña sin guardarla. */
    public static function apply(Campaign $campaign, array $draft): Campaign
    {
        foreach (self::FIELDS as $field) {
            if (array_key_exists($field, $draft)) {
                $campaign->setAttribute($field, $draft[$field]);
            }
        }

        return $campaign;
    }

    public static function forget(User $user, Campaign $campaign): void
    {
        Cache::forget(self::key($user, $campaign));
    }

    private static function key(User $user, Campaign $campaign): string
    {
        return "landing-draft:{$user->getKey()}:{$campaign->getKey()}";
    }

    /**
     * El estado del formulario trae las listas (Builder, Repeater) con claves uuid y las
     * imágenes como {uuid: ruta|archivo temporal}. Se deja con la forma que guarda el modelo.
     */
    private static function normalize(array $draft): array
    {
        $draft = self::lists($draft);

        foreach (['logo', 'hero_image'] as $field) {
            if (is_array($draft['branding'] ?? null) && array_key_exists($field, $draft['branding'])) {
                $draft['branding'][$field] = self::image($draft['branding'][$field]);
            }
        }

        // Imágenes de las secciones, a cualquier profundidad (columnas → elementos).
        if (is_array($draft['content'] ?? null)) {
            $draft['content'] = self::images($draft['content']);
        }

        return $draft;
    }

    private const IMAGE_KEYS = ['image', 'bg_image'];

    private static function images(array $value): array
    {
        foreach ($value as $key => $v) {
            $value[$key] = in_array($key, self::IMAGE_KEYS, true) ? self::image($v) : (is_array($v) ? self::images($v) : $v);
        }

        return $value;
    }

    private static function lists(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $out = array_map(fn ($v) => self::lists($v), $value);

        return $out !== [] && ! array_is_list($out) && self::hasUuidKeys($out) ? array_values($out) : $out;
    }

    private static function image(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value) ?: null;
        }

        if ($value instanceof TemporaryUploadedFile) {
            return $value->isPreviewable() ? $value->temporaryUrl() : null;
        }

        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function hasUuidKeys(array $value): bool
    {
        foreach (array_keys($value) as $key) {
            if (! is_string($key) || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $key)) {
                return false;
            }
        }

        return true;
    }
}
