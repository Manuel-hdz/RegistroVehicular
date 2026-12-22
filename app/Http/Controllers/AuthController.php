<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Intentos fallidos permitidos por usuario e IP: segundos de la ventana => máximo. */
    private const LOGIN_LIMITS = [60 => 5, 3600 => 20];

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse|Response
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = 'login|'.sha1(Str::lower(Str::transliterate($credentials['username'])).'|'.$request->ip());
        foreach (self::LOGIN_LIMITS as $seconds => $max) {
            if (RateLimiter::tooManyAttempts($throttleKey.'|'.$seconds, $max)) {
                return $this->tooManyAttempts($request, RateLimiter::availableIn($throttleKey.'|'.$seconds));
            }
        }
        foreach (array_keys(self::LOGIN_LIMITS) as $seconds) {
            RateLimiter::hit($throttleKey.'|'.$seconds, $seconds);
        }

        // Verifica si el usuario está activo antes de autenticar
        $user = \App\Models\User::where('username', $credentials['username'])->first();
        if ($user && $user->active === false) {
            app(\App\Services\SystemAudit::class)->record('login_failed', 'Acceso rechazado: usuario inactivo.', [], $user);
            return back()->withErrors(['username' => 'Usuario bloqueado. Contacte a sistemas.'])->onlyInput('username');
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            if (Auth::user()->active === false) {
                Auth::logout();
                return back()->withErrors(['username' => 'Usuario bloqueado. Contacte a sistemas.'])->onlyInput('username');
            }
            $request->session()->regenerate();
            foreach (array_keys(self::LOGIN_LIMITS) as $seconds) {
                RateLimiter::clear($throttleKey.'|'.$seconds);
            }
            // Guardar ID de sesión actual para forzar una sola sesión activa
            $user = Auth::user();
            $user->current_session_id = $request->session()->getId();
            $user->save();
            return redirect()->intended(route($user->isGuard() ? 'movements.index' : 'home'));
        }
        
        return back()->withErrors([
            'username' => 'Credenciales inválidas.',
        ])->onlyInput('username');
    }

    private function tooManyAttempts(Request $request, int $seconds): Response
    {
        app(\App\Services\SystemAudit::class)->record('login_failed', 'Acceso rechazado: demasiados intentos.', [
            'status_code' => 429,
            'metadata' => ['attempted_username' => $request->input('username')],
        ]);
        $request->session()->now('_old_input', ['username' => $request->input('username')]);
        $wait = $seconds > 60 ? ceil($seconds / 60).' minutos' : $seconds.' segundos';

        return response(view('auth.login')->withErrors(['username' => "Demasiados intentos. Espera {$wait} y vuelve a intentar."]), 429)
            ->header('Retry-After', (string) $seconds);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
