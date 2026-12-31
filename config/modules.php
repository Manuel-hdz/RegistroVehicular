<?php

/*
 * Catálogo de módulos y permisos.
 *
 * Reglas (ver App\Models\User):
 * - Sistemas (departamento) y SuperAdmin: todo.
 * - Administrador ("admin"): control total del módulo de su departamento, y de otros
 *   módulos solo si tiene acceso especial (users.module_permissions).
 * - Auxiliar ("user"): solo las acciones marcadas en users.module_actions[modulo].
 *   Cualquier acción concedida incluye poder consultar el módulo.
 * - Gerencia: consulta todos los módulos excepto Sistemas y Configuración, sin modificar.
 * - Módulos "confidential" (Clínica, Compromisos, Nóminas): Sistemas no entra por su departamento, y Gerencia solo si es el suyo; SuperAdmin sí.
 *
 * "departments" usa los valores normalizados de users.department.
 */
return [
    'modules' => [
        'almacen' => [
            'label' => 'Almacén',
            'departments' => ['almacen'],
            'actions' => [
                'ver' => 'Consultar inventario, movimientos y reportes',
                'entradas' => 'Registrar entradas de material',
                'salidas' => 'Registrar salidas y entregas',
                'materiales' => 'Editar materiales y refacciones',
                'ubicaciones' => 'Cambiar ubicaciones de materiales',
                'requisiciones' => 'Marcar materiales de requisiciones',
                'inventario' => 'Inventario físico, mínimos y máximos',
            ],
        ],
        'compras' => [
            'label' => 'Compras',
            'departments' => ['compras'],
            'actions' => [
                'ver' => 'Consultar requisiciones, pedidos y proveedores',
                'estatus' => 'Cambiar estatus de requisiciones',
                'pedidos' => 'Capturar cotizaciones y elaborar pedidos (los autoriza el administrador)',
                'proveedores' => 'Dar de alta y editar proveedores',
                'pagos' => 'Registrar pagos a proveedores',
                'caja_chica' => 'Manejar caja chica',
            ],
        ],
        'rrhh' => [
            'label' => 'Recursos Humanos',
            'departments' => ['recursos humanos', 'rrhh'],
            'actions' => [
                'ver' => 'Consultar personal, cardex y comedor',
                'personal' => 'Registrar y editar personal (altas y bajas)',
                'cardex' => 'Registrar e importar cardex',
                'sueldos' => 'Ver y editar el sueldo diario',
            ],
        ],
        // Aparte de rrhh: las unidades capturan aquí sin ver los expedientes de personal. Cada quien ve sus unidades (App\Models\HrUnit).
        'reclutamiento' => [
            'label' => 'Reclutamiento',
            'departments' => ['recursos humanos', 'rrhh'],
            'actions' => [
                'ver' => 'Consultar vacantes, postulantes, médicos y reportes de su unidad',
                'capturar' => 'Capturar vacantes, postulantes, seguimiento y médicos',
                'catalogos' => 'Editar perfiles de puesto y asignar unidades a los usuarios',
                'tabuladores' => 'Ver y editar los tabuladores de sueldo',
            ],
        ],
        // Las unidades capturan incidencias sin ver sueldos; por eso no es una acción de Nóminas. Usa las unidades de Reclutamiento.
        'prenomina' => [
            'label' => 'Pre-nómina',
            'departments' => ['recursos humanos', 'rrhh'],
            'actions' => [
                'ver' => 'Consultar la pre-nómina de su unidad',
                'capturar' => 'Capturar y enviar las incidencias de su unidad',
                'devolver' => 'Devolver a la unidad una pre-nómina enviada',
                'configurar' => 'Designar quién captura y la fecha límite',
            ],
        ],
        // Sin departamento a propósito: trae sueldos y descuentos de todos. Solo SuperAdmin y a quien se le dé el permiso, también dentro de RH.
        'nominas' => [
            'label' => 'Nóminas',
            'departments' => [],
            'confidential' => true,
            'actions' => [
                'ver' => 'Consultar nóminas, recibos y acumulados',
                'calcular' => 'Preparar nóminas, incidencias, bonos y descuentos',
                'cerrar' => 'Cerrar, reabrir y marcar como pagadas',
                'configurar' => 'Forma de pago de los trabajadores, conceptos y valores del año',
            ],
        ],
        'conductores' => [
            'label' => 'Conductores',
            'departments' => ['recursos humanos', 'rrhh'],
            'actions' => [
                'ver' => 'Consultar conductores',
                'editar' => 'Registrar y editar conductores',
            ],
        ],
        'mantenimiento' => [
            'label' => 'Mantenimiento',
            'departments' => ['mantenimiento'],
            'actions' => [
                'ver' => 'Consultar mantenimiento, backlog, mecánicos y órdenes de trabajo',
                'unidades' => 'Actualizar estado de mantenimiento de unidades',
                'backlog' => 'Registrar y actualizar backlog',
                'reparaciones' => 'Registrar y cerrar órdenes de trabajo',
                'mecanicos' => 'Registrar y editar mecánicos',
                'servicios' => 'Registrar y complementar órdenes de servicio externo',
                'preventivo' => 'Capturar lecturas, servicios preventivos y gamas',
                'combustible' => 'Registrar despachos de combustible y lubricantes',
                'checklist' => 'Capturar el checklist diario del operador',
                'componentes' => 'Registrar componentes mayores y sus montajes',
            ],
        ],
        'administracion' => [
            'label' => 'Vehículos y salidas',
            'departments' => ['mantenimiento'],
            'actions' => [
                'ver' => 'Consultar vehículos y documentos',
                'editar' => 'Registrar, editar e importar vehículos',
                'salidas' => 'Consultar y exportar reporte de salidas',
            ],
        ],
        'clinica' => [
            'label' => 'Clínica',
            'departments' => ['clinica'],
            // Datos médicos: Sistemas y Gerencia no entran por su departamento; solo SuperAdmin, la clínica o quien reciba el permiso.
            'confidential' => true,
            'actions' => [
                'ver' => 'Consultar expedientes médicos, consultas y medicamentos',
                'capturar' => 'Registrar y editar exámenes médicos y consultas',
                'medicamentos' => 'Dar de alta medicamentos, sus entradas y ajustes',
            ],
        ],
        'seguridad' => [
            'label' => 'Seguridad industrial',
            'departments' => ['seguridad industrial', 'seguridad'],
            'actions' => [
                'ver' => 'Consultar recorridos, accidentes y permisos de trabajo',
                'recorridos' => 'Registrar recorridos y cerrar anomalías',
                'accidentes' => 'Registrar accidentes e incidentes y sus acciones',
                'permisos' => 'Elaborar, cerrar y cancelar permisos de trabajo',
                'autorizar_permisos' => 'Autorizar permisos de trabajo',
            ],
        ],
        'laboratorio' => [
            'label' => 'Laboratorio',
            'departments' => ['laboratorio'],
            'actions' => [
                'ver' => 'Consultar muestras y pruebas de resistencia',
                'capturar' => 'Registrar muestras y rupturas',
            ],
        ],
        'produccion' => [
            'label' => 'Producción',
            'departments' => ['produccion'],
            'actions' => [
                'ver' => 'Consultar producción, presupuesto y colados',
                'bitacora' => 'Capturar producción diaria y presupuesto',
                'colados' => 'Registrar colados y su cobranza',
            ],
        ],
        'desarrollo' => [
            'label' => 'Desarrollo',
            'departments' => ['desarrollo'],
            'actions' => [
                'ver' => 'Consultar el avance de obra',
                'capturar' => 'Registrar avance, voladura y explosivos',
            ],
        ],
        'gerencia' => [
            'label' => 'Panel de Gerencia',
            'departments' => ['gerencia'],
            'actions' => [
                'ver' => 'Consultar los indicadores de todas las áreas',
            ],
        ],
        // Cada área ve lo suyo sin permiso (App\Models\Commitment); estas acciones son para todas las áreas.
        // Confidencial: trae datos de salud, así que Sistemas no lo ve todo por su departamento.
        'compromisos' => [
            'label' => 'Compromisos y minutas',
            'departments' => ['gerencia'],
            'confidential' => true,
            'actions' => [
                'ver' => 'Consultar los compromisos de todas las áreas y las minutas',
                'capturar' => 'Registrar avances en compromisos de cualquier área',
                'administrar' => 'Cargar y descargar el concentrado de la minuta',
            ],
        ],
        'proyectos' => [
            'label' => 'Proyectos',
            'departments' => ['sistemas'],
            'actions' => [
                'ver' => 'Consultar los proyectos y su avance',
                'capturar' => 'Crear proyectos y actualizar su avance',
            ],
        ],
        // Herramientas del departamento de Sistemas (resguardos, consumibles, Tailscale, Starlink).
        // La clave se conserva por los permisos guardados; la Configuración del sistema es solo del superadmin.
        'configuracion' => [
            'label' => 'Sistemas',
            'departments' => ['sistemas'],
            // Sin acciones parciales: solo acceso completo.
            'actions' => [],
        ],
    ],

    // Secciones de menú que comparten varios módulos: se ven si el usuario consulta alguno.
    'shared_sections' => [
        'refacciones' => ['almacen', 'mantenimiento'],
        'pendientes' => ['compras', 'almacen', 'mantenimiento'],
        // Compras complementa costos y factura de las órdenes de servicio externo.
        'servicios_externos' => ['mantenimiento', 'compras'],
    ],

    // Departamentos con acceso de consulta a todo (menos Sistemas y Configuración).
    'read_all_departments' => ['gerencia'],
];
