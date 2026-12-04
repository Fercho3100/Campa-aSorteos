<?php

namespace App\Http\Middleware;

use App\Support\CampaignDomains;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sirve la landing de una campaña en su dominio propio.
 *
 * promo.marca.cr/registro  →  (interno) /c/{slug}/registro
 *
 * Se reutilizan las rutas y controladores de siempre. En ese dominio solo se sirve
 * esa campaña: el panel, otras campañas y cualquier otra ruta dan 404.
 * Los enlaces generados con route() quedan limpios (sin /c/{slug}).
 */
class ServeCampaignDomain
{
    /** Rutas que se sirven tal cual en un dominio propio (assets). */
    private const PASSTHROUGH = ['build/*', 'storage/*', 'favicon.ico', 'robots.txt', 'up'];

    public function handle(Request $request, Closure $next): Response
    {
        $slug = CampaignDomains::slugFor($request->getHost());

        if ($slug === null) {
            return $next($request);
        }

        $prefix = "/c/{$slug}";
        $path = '/'.ltrim($request->path(), '/');

        if (! $request->is(...self::PASSTHROUGH)) {
            // Ya viene con el prefijo de esta campaña (enlaces viejos): se acepta tal cual.
            if (! Str::startsWith($path.'/', $prefix.'/')) {
                if (Str::startsWith($path, ['/c/', '/admin', '/filament', '/livewire'])) {
                    abort(404);
                }

                $this->rewrite($request, $prefix.($path === '/' ? '' : $path));
            }

            // El generador de URLs es compartido: solo se limpian los enlaces de este mismo host.
            $host = $request->getHost();
            URL::formatPathUsing(fn (string $p) => request()->getHost() === $host && Str::startsWith($p.'/', $prefix.'/')
                ? (Str::after($p, $prefix) ?: '/')
                : $p);
        }

        return $next($request);
    }

    private function rewrite(Request $request, string $path): void
    {
        $query = $request->getQueryString();
        $server = $request->server->all();
        $server['REQUEST_URI'] = $path.($query ? '?'.$query : '');

        // initialize() limpia los cachés internos de ruta (pathInfo) de Symfony.
        $request->initialize(
            $request->query->all(),
            $request->request->all(),
            $request->attributes->all(),
            $request->cookies->all(),
            $request->files->all(),
            $server,
            $request->getContent(),
        );
    }
}
