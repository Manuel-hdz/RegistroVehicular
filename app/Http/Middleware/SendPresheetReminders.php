<?php

namespace App\Http\Middleware;

use App\Support\PresheetDeadline;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/** Avisos de la pre-nómina: se revisan cada 15 minutos con el uso del sistema, después de responder. Las tareas programadas de GitHub llegan con horas de retraso. */
class SendPresheetReminders
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(): void
    {
        rescue(fn () => Cache::add('presheet_reminders', 1, now()->addMinutes(15)) && PresheetDeadline::remind());
    }
}
