<?php

/*
 * Checador. El reloj escribe sus checadas en la base de SISAD (bd_recursos.detalle_checador) de la red interna.
 * Una PC de esa red corre "php artisan checador:enviar" (Programador de tareas, cada 15 min) y las manda a este
 * sistema por HTTPS. Las dos partes comparten ATTENDANCE_SYNC_TOKEN.
 */
return [
    // Clave compartida. En Hostinger y en la PC de la red interna debe ser la misma. Vacía = recepción apagada.
    'sync_token' => env('ATTENDANCE_SYNC_TOKEN'),

    // Solo en la PC de la red interna: dirección base del sistema en Hostinger (https://…).
    'sync_url' => env('ATTENDANCE_SYNC_URL'),

    // Ventana para ligar checadas al día de un turno: minutos antes del inicio y después del fin.
    'window_before_minutes' => 180,
    'window_after_minutes' => 300,
];
