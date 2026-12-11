<?php

/*
 * Compras: datos que aparecen en el formato de pedido (orden de compra).
 * Se pueden ajustar con variables COMPRAS_* en el .env de cada servidor.
 */
return [
    // Tasa de IVA por omisión al generar un pedido.
    'tax_rate' => (float) env('COMPRAS_IVA', 0.16),

    'company' => [
        'name' => env('COMPRAS_EMPRESA', env('APP_NAME', 'Empresa')),
        'rfc' => env('COMPRAS_RFC'),
        'address' => env('COMPRAS_DOMICILIO'),
        'phone' => env('COMPRAS_TELEFONO'),
        'email' => env('COMPRAS_CORREO'),
        // Ruta pública del logotipo (ej. images/logo.png), opcional.
        'logo' => env('COMPRAS_LOGO', 'images/logo_marca_oscuro.png'),
        // Texto al pie del pedido (condiciones generales), opcional.
        'footer' => env('COMPRAS_PIE_PEDIDO', 'Favor de indicar el número de pedido en su factura y remisión.'),
    ],
];
