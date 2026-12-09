<?php

/*
 * Migración desde SISAD (sistema anterior).
 *
 * La exportación corre en una PC de la red interna que alcanza el servidor de SISAD
 * (conexión "sisad" en config/database.php, variables SISAD_DB_* en el .env de esa PC).
 * La importación corre en Hostinger por SSH y solo lee el archivo exportado.
 */
return [

    // Carpeta donde se guardan y leen los archivos de exportación.
    'export_path' => storage_path('app/sisad'),

    'users' => [
        // Valor de users.legacy_source para los usuarios que vienen de SISAD.
        'source' => 'sisad',

        // depto de SISAD (en minúsculas y sin acentos) => departamento en este sistema.
        // Valores tomados de bd_usuarios.usuarios (exportación del 2026-12-08).
        // Un depto que no esté aquí se importa sin departamento y se reporta.
        'departments' => [
            'almacen' => 'almacen',
            'compras' => 'compras',
            'recursoshumanos' => 'recursos humanos',
            'recursos humanos' => 'recursos humanos',
            'sistemas' => 'sistemas',
            'gerenciatecnica' => 'gerencia',
            'direcciongral' => 'gerencia',
            // Las áreas de mantenimiento de SISAD forman un solo departamento (se guarda el original).
            'mttoconcreto' => 'mantenimiento',
            'mttomina' => 'mantenimiento',
            'mttoelectrico' => 'mantenimiento',
            'llantas' => 'mantenimiento',
            // Departamentos sin módulo todavía: sus usuarios no ven nada hasta migrar su módulo.
            'clinica' => 'clinica',
            'contabilidad' => 'contabilidad',
            'desarrollo' => 'desarrollo',
            'laboratorio' => 'laboratorio',
            'lampisteria' => 'lampisteria',
            'paileria' => 'paileria',
            'produccion' => 'produccion',
            'seguridadindustrial' => 'seguridad industrial',
            // "Panel" es una cuenta técnica de SISAD: queda sin departamento para revisarla.
        ],

        // tipo_usuario de SISAD => rol en este sistema.
        //  - administrador: Administrador de módulo (control total de su módulo).
        //  - auxiliar/externo: Auxiliar (consulta su módulo; su administrador le asigna acciones).
        // Nadie se importa como superadmin: ese rol se asigna a mano.
        'roles' => [
            'administrador' => 'admin',
            'gerencia' => 'admin',
            'auxiliar' => 'user',
            'externo' => 'user',
        ],
        'default_role' => 'user',

        // Centro de costos que reciben los usuarios importados (igual que al crear un usuario).
        'default_cost_center_code' => 'INDIRECTOS-MATRIZ',
    ],

    'requisitions' => [
        // Valor de requisitions.legacy_source para las requisiciones que vienen de SISAD.
        'source' => 'sisad',

        // Se migran las abiertas (cualquier fecha) y todas las de los últimos N años.
        'history_years' => 2,

        // Estados de SISAD que cierran una requisición (en mayúsculas y sin acentos).
        'closed_states' => ['ENTREGADA', 'CANCELADA', 'NO AUTORIZADA'],

        // Base de SISAD => departamento en este sistema. Una base que no esté aquí se
        // importa sin departamento (solo la ve Sistemas) y se reporta.
        'databases' => [
            'bd_almacen' => 'almacen',
            'bd_aseguramiento' => 'calidad',
            'bd_clinica' => 'clinica',
            'bd_desarrollo' => 'desarrollo',
            'bd_gerencia' => 'gerencia',
            'bd_laboratorio' => 'laboratorio',
            'bd_lampisteria' => 'lampisteria',
            'bd_mantenimiento' => 'mantenimiento',
            'bd_mantenimientoe' => 'mantenimiento',
            'bd_paileria' => 'paileria',
            'bd_produccion' => 'produccion',
            'bd_recursos' => 'recursos humanos',
            'bd_seguridad' => 'seguridad industrial',
        ],

        // requisiciones.estado de SISAD => estatus de la requisición.
        'states' => [
            'ENVIADA' => 'pending',
            'COTIZANDO' => 'reviewing',
            'EN PROCESO' => 'in_process',
            'EN TRANSITO' => 'in_transit',
            'PEDIDO' => 'purchased',
            'ENTREGADA' => 'delivered',
            'CANCELADA' => 'cancelled',
            'NO AUTORIZADA' => 'rejected',
            'POR AUTORIZAR' => 'awaiting_authorization',
        ],

        // detalle_requisicion.estado de SISAD => estado de la partida.
        'item_states' => [
            0 => 'pending', 1 => 'pending', 2 => 'ordered', 3 => 'cancelled', 4 => 'quoting',
            5 => 'in_process', 6 => 'in_transit', 7 => 'delivered', 8 => 'pending', 9 => 'cancelled',
        ],

        // requisiciones.prioridad de SISAD => prioridad.
        'priorities' => ['URGENTE' => 'urgente', 'ALTA' => 'urgente', 'MEDIA' => 'media', 'NORMAL' => 'media', 'BAJA' => 'baja'],

        // Centro de costos para las requisiciones importadas (la cuenta de SISAD se guarda aparte).
        'default_cost_center_code' => 'INDIRECTOS-MATRIZ',
    ],

    'maintenance' => [
        'source' => 'sisad',

        // control de costos del equipo en SISAD => código del centro de costos aquí. Los que no estén quedan sin centro.
        'cost_centers' => [
            'CONT004' => 'ZARPEO-SAN-MARTIN',
            'CONT008' => 'INDIRECTOS-MATRIZ',
            'CONT037' => 'ZARPEO-ASIENTOS',
            'CONT041' => 'CONTRAPOZOS-CHARCAS',
            'CONT042' => 'CONTRAPOZOS-BACIS',
        ],

        // depto de la orden de servicio (minúsculas) => departamento.
        'departments' => ['mttoconcreto' => 'mtto_concreto', 'mttomina' => 'mtto_mina', 'produccion' => 'produccion'],

        // clasificación (sin acentos, minúsculas) => clasificación.
        'classifications' => ['servicios' => 'servicios', 'reparacion' => 'reparacion', 'fabricacion' => 'fabricacion',
            'reconstruccion' => 'reconstruccion', 'garantia' => 'garantia'],

        'currencies' => ['PESOS' => 'MXN', 'DOLARES' => 'USD', 'EUROS' => 'EUR'],
    ],

    'purchasing' => [
        'source' => 'sisad',

        // Pedidos de los últimos N años (los proveedores se pasan todos).
        'history_years' => 2,

        // Un proveedor queda activo si tuvo pedido en los últimos N años.
        'active_supplier_years' => 2,

        // pedido.estado de SISAD (es el estado de pago) => [estatus del pedido, estado de pago].
        'states' => [
            'NO PAGADO' => ['authorized', 'unpaid'],
            'PAGADO' => ['authorized', 'paid'],
            'RECIBIDO' => ['received', 'unpaid'],
            'CANCELADO' => ['cancelled', 'unpaid'],
        ],

        // detalles_pedido.estado de SISAD => estado de la partida del pedido.
        'item_states' => [1 => 'pending', 2 => 'received', 3 => 'cancelled'],

        'currencies' => ['PESOS' => 'MXN', 'DOLARES' => 'USD'],
    ],
];

