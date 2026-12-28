<?php

namespace App\Landing;

/**
 * Bloques de la landing con listas: galería de fotos, logos (comercios, aliados) y redes sociales.
 * Valida lo que guardó la marca (listas cerradas, enlaces solo http/https) y lo deja listo
 * para las vistas compartidas en templates/libre/blocks/{gallery,logos,social}.
 */
final class ExtraBlocks
{
    public const MAX_ITEMS = 24;

    /** Proporción de las fotos → aspect-ratio (null = la de cada foto). */
    public const RATIOS = ['square' => '1 / 1', 'landscape' => '4 / 3', 'portrait' => '3 / 4', 'original' => null];

    public const LOGO_SIZES = ['sm' => '40px', 'md' => '56px', 'lg' => '80px'];

    public const NETWORKS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'x' => 'X',
        'whatsapp' => 'WhatsApp',
        'web' => 'Sitio web',
    ];

    /** @return array{layout: string, columns: int, ratio: ?string, items: list<array{src: string, alt: string, caption: ?string}>} */
    public static function gallery(array $data): array
    {
        $items = collect(self::list($data['items'] ?? []))
            ->map(fn (array $i) => ($src = Media::url($i['image'] ?? null)) ? [
                'src' => $src,
                'alt' => (string) ($i['alt'] ?? ''),
                'caption' => filled($i['caption'] ?? null) ? (string) $i['caption'] : null,
            ] : null)
            ->filter()->take(self::MAX_ITEMS)->values()->all();

        $columns = (int) ($data['columns'] ?? 3);
        $ratio = is_string($data['ratio'] ?? null) && array_key_exists($data['ratio'], self::RATIOS) ? $data['ratio'] : 'square';

        return [
            'layout' => ($data['layout'] ?? 'grid') === 'carousel' ? 'carousel' : 'grid',
            'columns' => in_array($columns, [2, 3, 4], true) ? $columns : 3,
            'ratio' => self::RATIOS[$ratio],
            'items' => $items,
        ];
    }

    /** @return array{size: string, grayscale: bool, items: list<array{src: ?string, name: string, url: ?string}>} */
    public static function logos(array $data): array
    {
        $items = collect(self::list($data['items'] ?? []))
            ->map(function (array $i) {
                $src = Media::url($i['image'] ?? null);
                $name = trim((string) ($i['name'] ?? ''));

                return $src || $name !== '' ? ['src' => $src, 'name' => $name, 'url' => self::url($i['url'] ?? null)] : null;
            })
            ->filter()->take(self::MAX_ITEMS)->values()->all();

        return [
            'size' => self::LOGO_SIZES[$data['size'] ?? 'md'] ?? self::LOGO_SIZES['md'],
            'grayscale' => (bool) ($data['grayscale'] ?? false),
            'items' => $items,
        ];
    }

    /** @return array{style: string, items: list<array{network: string, label: string, url: string}>} */
    public static function social(array $data): array
    {
        $items = collect(self::list($data['links'] ?? []))
            ->map(function (array $i) {
                $network = $i['network'] ?? null;
                if (! array_key_exists((string) $network, self::NETWORKS)) {
                    return null;
                }
                $url = $network === 'whatsapp' ? self::whatsapp($i['url'] ?? null) : self::url($i['url'] ?? null);

                return $url ? ['network' => $network, 'label' => self::NETWORKS[$network], 'url' => $url] : null;
            })
            ->filter()->take(12)->values()->all();

        return [
            'style' => ($data['style'] ?? 'icons') === 'buttons' ? 'buttons' : 'icons',
            'items' => $items,
        ];
    }

    /** Solo enlaces http(s) bien formados. */
    public static function url(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value !== '' && ! preg_match('#^https?://#i', $value) && preg_match('/^[a-z0-9.-]+\.[a-z]{2,}(\/|$)/i', $value)) {
            $value = 'https://'.$value; // «www.marca.com» → https://www.marca.com
        }

        return filter_var($value, FILTER_VALIDATE_URL) && preg_match('#^https?://[^\s"<>]+$#i', $value) ? $value : null;
    }

    /** WhatsApp: enlace http(s) o un número (con o sin +506, espacios o guiones) → https://wa.me/… */
    public static function whatsapp(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if (preg_match('/^\+?[\d\s()-]{8,20}$/', $value)) {
            $digits = preg_replace('/\D/', '', $value);

            return 'https://wa.me/'.(strlen($digits) === 8 ? '506'.$digits : $digits); // 8 dígitos: número de Costa Rica
        }

        return self::url($value);
    }

    /** @return list<array> */
    private static function list(mixed $value): array
    {
        return is_array($value) ? array_values(array_filter($value, 'is_array')) : [];
    }
}
