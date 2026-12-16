<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Chat interno: solo si el superadministrador lo encendió y la cuenta tiene el chat habilitado. */
class ChatAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->canUseChat(), 403, 'El chat interno no está disponible para tu cuenta.');

        return $next($request);
    }
}
