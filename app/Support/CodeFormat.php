<?php

namespace App\Support;

/**
 * Formato de los códigos impresos en empaques.
 *
 * El alfabeto excluye 0/O y 1/I/L para evitar confusiones al digitar desde el celular.
 * 31 símbolos × 10 posiciones ≈ 8.2e14 combinaciones: adivinar un código válido es
 * inviable aun con millones impresos, y además hay rate limiting por IP/participante.
 */
final class CodeFormat
{
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public static function random(int $length = 10, string $prefix = ''): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $out = '';
        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, $max)];
        }

        return strtoupper($prefix).$out;
    }

    /** Lo que digita el usuario → lo que se busca en BD. Quita espacios/guiones y pasa a mayúsculas. */
    public static function normalize(string $input): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input) ?? '');
    }

    /** Para impresión: ABCD-EFGH-JK */
    public static function display(string $code, int $group = 4): string
    {
        return implode('-', str_split($code, $group));
    }
}
