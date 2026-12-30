{{-- Reemplaza la plantilla de Laravel: sus páginas 401, 402, 403, 404, 419, 429, 500 y 503 la usan, además de 4xx y 5xx.
     Sin sesión ni base de datos: debe abrir aunque ambas fallen. --}}
@php
    $code = trim($__env->yieldContent('code'));
    [$title, $text] = [
        '401' => ['Necesitas iniciar sesión', 'Entra con tu usuario para ver esta página.'],
        '402' => ['Pago requerido', 'Esta función no está disponible en este momento.'],
        '403' => ['Sin permiso', 'Tu cuenta no tiene permiso para ver esta página. Si lo necesitas, pídelo a tu administrador.'],
        '404' => ['Página no encontrada', 'La dirección no existe o el registro ya fue eliminado.'],
        '405' => ['Acción no disponible', 'Esta página no se puede abrir de esa forma. Vuelve e inténtalo desde el menú.'],
        '413' => ['Archivo demasiado grande', 'Lo que intentas subir supera el tamaño permitido.'],
        '419' => ['La página caducó', 'Pasó demasiado tiempo sin actividad. Vuelve, recarga la página e inténtalo de nuevo.'],
        '429' => ['Demasiados intentos', 'Espera un momento antes de volver a intentarlo.'],
        '500' => ['Error del servidor', 'Algo falló de nuestro lado. Inténtalo de nuevo y, si continúa, avisa a Sistemas.'],
        '503' => ['Sistema en mantenimiento', 'Estamos haciendo ajustes. Vuelve a intentarlo en unos minutos.'],
    ][$code] ?? ['No se pudo completar', 'Vuelve a la página anterior e inténtalo de nuevo.'];

    // Solo los mensajes propios de abort(): los de Laravel vienen en inglés y los de una falla interna traen datos técnicos.
    $own = isset($exception) && ! $exception->getPrevious() ? $exception->getMessage() : '';
    if ($own !== '' && ! preg_match('/^(The |This |Too Many|Service Unavailable|Invalid |Unauthor)/', $own)) {
        $text = $own;
    }
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <link rel="icon" type="image/png" href="@publicAsset('images/favicon.png')">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; font-family: "Manrope", "Segoe UI", system-ui, sans-serif; background: #f3f5f4; color: #1c2b24; line-height: 1.5; }
        main { width: min(480px, 100%); padding: 32px; text-align: center; background: #fff; border: 1px solid #e3e8e5; border-top: 4px solid #006847; border-radius: 10px; box-shadow: 0 1px 3px rgba(16, 40, 30, .08); }
        small { color: #5f6f67; font-weight: 700; }
        h1 { margin: 6px 0 10px; font-size: 1.5rem; }
        p { margin: 0 0 22px; color: #46574f; overflow-wrap: anywhere; }
        a { display: inline-block; margin: 4px; padding: 10px 18px; border: 1px solid #006847; border-radius: 8px; color: #006847; font-weight: 700; text-decoration: none; }
        a.main { background: #006847; color: #fff; }
    </style>
</head>
<body>
    <main>
        <small>Error {{ $code }}</small>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        <a href="javascript:history.back()">Volver</a>
        <a class="main" href="{{ url('/') }}">Ir al inicio</a>
    </main>
</body>
</html>
