<?php

namespace App\Support;

use App\Rules\PassesTurnstile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Captcha Cloudflare Turnstile para la landing.
 *
 * Sin claves configuradas está desactivado (desarrollo y tests). Si Cloudflare no responde,
 * falla cerrado: se rechaza el intento (el participante puede reintentar). Preferimos eso a
 * abrir la puerta a bots justo cuando la verificación no está disponible.
 */
final class Turnstile
{
    public const FIELD = 'cf-turnstile-response';

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function enabled(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public static function siteKey(): ?string
    {
        return config('services.turnstile.site_key');
    }

    public static function verify(?string $token, ?string $ip = null): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (blank($token) || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(5)->post(self::VERIFY_URL, array_filter([
                'secret' => config('services.turnstile.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]));

            return $response->ok() && $response->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Turnstile no disponible', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /** Reglas de validación para el campo del widget (vacío si está desactivado). */
    public static function rules(?string $ip): array
    {
        if (! self::enabled()) {
            return [];
        }

        return [self::FIELD => ['required', 'string', new PassesTurnstile($ip)]];
    }

    public static function messages(): array
    {
        return [self::FIELD.'.required' => 'Confirmá que no sos un robot.'];
    }
}
