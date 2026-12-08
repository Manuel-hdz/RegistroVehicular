<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Uso en rutas: ->middleware('module:almacen,salidas')
 * Permite la acción si el usuario tiene control total del módulo o esa acción concedida.
 */
class ModuleActionMiddleware
{
    public function handle(Request $request, Closure $next, string $module, string $action = 'ver')
    {
        $user = $request->user();
        if (! $user) {
            throw new AccessDeniedHttpException('No autenticado.');
        }

        if ($user->active === false) {
            throw new AccessDeniedHttpException('Usuario bloqueado.');
        }

        if (! $user->canPerform($module, $action)) {
            throw new AccessDeniedHttpException('No tienes permiso para esta acción en este módulo.');
        }

        return $next($request);
    }
}
