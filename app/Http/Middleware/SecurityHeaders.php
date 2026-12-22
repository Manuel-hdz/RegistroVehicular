<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeaders
{
    /** 'unsafe-inline' es necesario: las vistas usan <script>, <style> y onclick en la propia página. */
    private const CSP = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net https://code.jquery.com",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdn.datatables.net https://fonts.googleapis.com",
        "font-src 'self' data: https://cdn.jsdelivr.net https://fonts.gstatic.com",
        "img-src 'self' data: blob: https://cdn.datatables.net",
        "connect-src 'self' https://cdn.datatables.net",
        "base-uri 'self'",
        "form-action 'self'",
        "frame-ancestors 'self'",
    ];

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        header_remove('X-Powered-By'); // lo agrega PHP, no Laravel; expose_php no se puede cambiar en Hostinger
        $csp = self::CSP;
        if ($request->isSecure()) {
            $csp[] = 'upgrade-insecure-requests';
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $response->headers->set('Content-Security-Policy', implode('; ', $csp));
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // La cámara se permite al propio sitio: la usan el checador y el escáner de QR.
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=(self)');

        return $response;
    }
}
