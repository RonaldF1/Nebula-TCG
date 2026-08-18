<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Verifica que el usuario haya iniciado sesión y que su campo es_admin sea true
        if (! $request->user() || ! $request->user()->es_admin) {
            abort(403, 'Acceso denegado: Se requieren permisos de administrador.');
        }

        return $next($request);
    }
}