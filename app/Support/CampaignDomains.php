<?php

namespace App\Support;

use App\Models\Campaign;
use Illuminate\Support\Facades\Cache;

/**
 * Dominio propio → campaña. Se consulta en cada request a un host que no es el de la
 * aplicación, así que se cachea (incluido el "no existe", para no golpear la BD).
 */
final class CampaignDomains
{
    /** Hostname válido: etiquetas de letras/números/guiones, al menos un punto, sin esquema ni puerto. */
    public const PATTERN = '/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

    public static function appHost(): string
    {
        return strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public static function normalize(?string $domain): ?string
    {
        if (blank($domain)) {
            return null;
        }

        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain);

        return rtrim(explode('/', $domain)[0], '.') ?: null;
    }

    public static function slugFor(string $host): ?string
    {
        $host = strtolower($host);

        if ($host === self::appHost() || in_array($host, ['localhost', '127.0.0.1'], true)) {
            return null;
        }

        $slug = Cache::remember(self::key($host), now()->addMinutes(10), fn () => Campaign::query()
            ->where('custom_domain', $host)
            ->value('slug') ?? '');

        return $slug !== '' ? $slug : null;
    }

    public static function forget(?string $host): void
    {
        if ($host) {
            Cache::forget(self::key(strtolower($host)));
        }
    }

    private static function key(string $host): string
    {
        return 'campaign-domain:'.$host;
    }
}
