<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Extrae datos de una factura a partir del texto del OCR. Heurístico: lo que no
 * encuentra queda en null. Pensado para facturas/tiquetes de Costa Rica
 * (clave de 50 dígitos, consecutivo de 20, montos con ₡ y "." o "," de miles).
 */
final class InvoiceTextParser
{
    /** @return array{numbers: string[], date: ?string, total: ?float, store: ?string} */
    public static function parse(string $text): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $text) ?: []), fn ($l) => $l !== ''));

        return [
            'numbers' => self::numbers($text),
            'date' => self::date($text),
            'total' => self::total($lines),
            'store' => self::store($lines),
        ];
    }

    /**
     * Posibles números de factura, normalizados como Invoice::normalizeNumber()
     * (solo alfanumérico en mayúsculas). Incluye claves de 50 dígitos y consecutivos.
     *
     * @return string[]
     */
    public static function numbers(string $text): array
    {
        $found = [];

        // Secuencias de dígitos con separadores típicos: 001-00001-01-0000012345, 506 0101 2026...
        preg_match_all('/\d[\d\-\s.]{4,}\d/u', $text, $m);
        foreach ($m[0] as $raw) {
            $digits = preg_replace('/\D/', '', $raw);
            if (strlen($digits) >= 6) {
                $found[] = $digits;
            }
        }

        // Tokens alfanuméricos (ej. "FE-2026-000777", "A12345") con al menos 3 dígitos.
        preg_match_all('/[A-Za-z0-9][A-Za-z0-9\-]{4,}/u', $text, $m);
        foreach ($m[0] as $raw) {
            $token = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw));
            if (preg_match_all('/\d/', $token) >= 3 && strlen($token) >= 5) {
                $found[] = $token;
            }
        }

        return array_values(array_unique($found));
    }

    public static function date(string $text): ?string
    {
        $patterns = [
            '/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})\b/' => fn ($m) => [$m[3], $m[2], $m[1]],
            '/\b(\d{4})[\/\-.](\d{1,2})[\/\-.](\d{1,2})\b/' => fn ($m) => [$m[1], $m[2], $m[3]],
            '/\b(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2})\b/' => fn ($m) => ['20'.$m[3], $m[2], $m[1]],
        ];

        foreach ($patterns as $regex => $order) {
            if (preg_match_all($regex, $text, $all, PREG_SET_ORDER)) {
                foreach ($all as $m) {
                    [$y, $mo, $d] = $order($m);
                    if (checkdate((int) $mo, (int) $d, (int) $y) && $y >= 2000 && $y <= 2100) {
                        try {
                            return CarbonImmutable::create((int) $y, (int) $mo, (int) $d)->toDateString();
                        } catch (Throwable) {
                        }
                    }
                }
            }
        }

        return null;
    }

    /** Mayor monto en líneas con "TOTAL" (sin contar subtotales). */
    public static function total(array $lines): ?float
    {
        $best = null;

        foreach ($lines as $line) {
            $plain = Str::ascii(Str::lower($line));
            if (! str_contains($plain, 'total') || preg_match('/sub\s*-?\s*total/', $plain)) {
                continue;
            }

            preg_match_all('/\d{1,3}(?:[.,\s]\d{3})+(?:[.,]\d{1,2})?|\d+(?:[.,]\d{1,2})?/', $line, $m);
            foreach ($m[0] as $raw) {
                $amount = self::amount($raw);
                if ($amount !== null && ($best === null || $amount > $best)) {
                    $best = $amount;
                }
            }
        }

        return $best;
    }

    /**
     * "₡2.400,50" / "2,400.50" / "2.400" / "2 400" / "2400,5" → float.
     *  - Con "." y ",": el último que aparece es el decimal.
     *  - Con uno solo: es decimal si aparece una vez y le siguen 1–2 dígitos; si no, son miles.
     */
    public static function amount(string $raw): ?float
    {
        $raw = preg_replace('/[^\d.,]/', '', $raw);
        if ($raw === '' || ! preg_match('/\d/', $raw)) {
            return null;
        }

        $hasDot = str_contains($raw, '.');
        $hasComma = str_contains($raw, ',');

        if ($hasDot && $hasComma) {
            $decimal = strrpos($raw, '.') > strrpos($raw, ',') ? '.' : ',';
        } elseif ($hasDot || $hasComma) {
            $sep = $hasDot ? '.' : ',';
            $after = strlen($raw) - strrpos($raw, $sep) - 1;
            $decimal = substr_count($raw, $sep) === 1 && $after >= 1 && $after <= 2 ? $sep : null;
        } else {
            $decimal = null;
        }

        if ($decimal === null) {
            return (float) preg_replace('/\D/', '', $raw);
        }

        $pos = strrpos($raw, $decimal);

        return (float) (preg_replace('/\D/', '', substr($raw, 0, $pos)).'.'.substr($raw, $pos + 1));
    }

    /** Primera línea con texto "de nombre" (el comercio suele ir arriba). */
    public static function store(array $lines): ?string
    {
        foreach (array_slice($lines, 0, 6) as $line) {
            if (preg_match_all('/\p{L}/u', $line) >= 4 && ! preg_match('/factura|tiquete|fecha|cliente|c[ée]dula/iu', $line)) {
                return Str::limit($line, 120, '');
            }
        }

        return null;
    }
}
