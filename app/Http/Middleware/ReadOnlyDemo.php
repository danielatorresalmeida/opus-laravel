<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ReadOnlyDemo
{
    private const READ_ROUTES = [
        'composers.index',
        'composers.show',
        'compositions.show',
        'sources.index',
        'catalogue.fallback',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('opus.demo_read_only') === false) {
            return $next($request);
        }

        // Fail closed on all unknown methods and routes. The root redirect
        // is the only unnamed route intentionally permitted.
        $route = $request->route();
        $allowed = in_array($request->method(), ['GET', 'HEAD'], true)
            && ($request->path() === '/' && $route?->uri() === '/'
                || in_array($route?->getName(), self::READ_ROUTES, true));

        abort_unless($allowed, 403, 'Demonstração disponível apenas para consulta do catálogo.');

        return $next($request);
    }
}
