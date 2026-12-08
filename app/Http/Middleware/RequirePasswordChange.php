<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mientras el usuario tenga una contraseña temporal (asignada por Sistemas o
 * importada de SISAD) solo puede abrir la pantalla para cambiarla o salir.
 */
class RequirePasswordChange
{
    private const ALLOWED_ROUTES = ['password.change', 'password.change.update', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->must_change_password && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            if ($request->expectsJson()) {
                abort(403, 'Debes cambiar tu contraseña antes de continuar.');
            }

            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
