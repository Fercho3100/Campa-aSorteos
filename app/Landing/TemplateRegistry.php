<?php

namespace App\Landing;

use App\Enums\ActivationMethod;
use App\Models\Campaign;
use Illuminate\Support\Str;

/**
 * Plantillas disponibles. Cada una es una carpeta en resources/views/landing/templates/
 * con template.php (metadatos + tema + contenido de ejemplo), layout.blade.php,
 * blocks/*.blade.php (opcional; si falta un bloque se usa el de "libre") y su CSS en
 * resources/css/landing/{clave}.css.
 */
final class TemplateRegistry
{
    public const DEFAULT = 'libre';

    /** Orden en el panel. */
    public const KEYS = ['libre', 'fiesta', 'fresco', 'premium', 'semillas'];

    /** @var array<string,Template> */
    private static array $cache = [];

    /** @return array<string,Template> */
    public static function all(): array
    {
        return collect(self::KEYS)
            // Solo plantillas completas (definición + layout).
            ->filter(fn ($k) => self::complete($k))
            ->mapWithKeys(fn ($k) => [$k => self::get($k)])
            ->all();
    }

    public static function get(?string $key): Template
    {
        $key = in_array($key, self::KEYS, true) && self::complete($key) ? $key : self::DEFAULT;

        return self::$cache[$key] ??= new Template(...[...require self::path($key), 'key' => $key]);
    }

    public static function for(Campaign $campaign): Template
    {
        return self::get($campaign->template);
    }

    /**
     * Contenido de ejemplo de la plantilla con los nombres reales de la campaña.
     *
     * Marcadores: {campaign}, {brand} y, según el método de activación, {accion}
     * ("ingresá el código del empaque" / "subí la foto de tu factura"), {Accion} (con
     * mayúscula), {fuente} ("código" / "factura") y {fuentes} ("códigos" / "facturas").
     */
    public static function sampleContent(string $key, string $campaignName, string $brandName, ActivationMethod|string|null $method = null): array
    {
        $isInvoice = ($method instanceof ActivationMethod ? $method : ActivationMethod::tryFrom((string) $method)) === ActivationMethod::Invoice;
        $vars = [
            '{campaign}' => $campaignName,
            '{brand}' => $brandName,
            '{accion}' => $isInvoice ? 'subí la foto de tu factura' : 'ingresá el código del empaque',
            '{Accion}' => $isInvoice ? 'Subí la foto de tu factura' : 'Ingresá el código del empaque',
            '{fuente}' => $isInvoice ? 'factura' : 'código',
            '{fuentes}' => $isInvoice ? 'facturas' : 'códigos',
        ];
        $replace = fn ($value) => is_string($value) ? strtr($value, $vars) : $value;

        return collect(self::get($key)->blocks)->map(function (array $block) use ($replace) {
            array_walk_recursive($block, function (&$v) use ($replace) {
                $v = $replace($v);
            });

            return $block;
        })->all();
    }

    /** @return array<string,string> clave → nombre (para el panel) */
    public static function options(): array
    {
        return collect(self::all())->map(fn (Template $t) => $t->name)->all();
    }

    private static function complete(string $key): bool
    {
        return file_exists(self::path($key)) && file_exists(dirname(self::path($key)).'/layout.blade.php');
    }

    private static function path(string $key): string
    {
        return resource_path('views/landing/templates/'.Str::slug($key).'/template.php');
    }
}
