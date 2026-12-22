<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Auth\Recaller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SingleSession
{
    public function handle(Request $request, Closure $next)
    {
        $originalUser = $request->attributes->get('original_user');
        $user = $originalUser instanceof User ? $originalUser : $request->user();

        if ($user && $user->current_session_id && $user->current_session_id !== $request->session()->getId()) {
            if ($this->isRemembered($request, $user)) {
                $user->forceFill(['current_session_id' => $request->session()->getId()])->save();

                return $next($request);
            }

            // Solo este equipo: Auth::logout() anularía también el "Recordarme" del equipo que sigue dentro.
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/')->with('session_conflict', 'Tu cuenta se ha iniciado en otro dispositivo. Se cerro la sesion en este equipo.');
        }

        return $next($request);
    }

    /** Cada acceso cambia el token, así que una cookie "Recordarme" vigente solo puede ser del último equipo que entró. */
    private function isRemembered(Request $request, User $user): bool
    {
        $cookie = $request->cookies->get(Auth::guard()->getRecallerName());
        if (! is_string($cookie) || $user->active === false || ! $user->getRememberToken()) {
            return false;
        }
        $recaller = new Recaller($cookie);

        return $recaller->valid() && $recaller->id() === (string) $user->id && hash_equals($user->getRememberToken(), $recaller->token());
    }
}
