<?php

/*
 * Videotutoriales del menú Inicio › Tutoriales. La clave es el nombre del archivo sin .mp4.
 * Los videos NO van en el repositorio: el superadministrador los sube en esa misma pantalla y quedan en storage/app/private/tutoriales.
 *
 * - permiso: [módulo, acción] de config/modules.php; solo lo ve quien puede hacer esa acción. null = cualquier usuario con sesión.
 * - vigilancia => false: no se muestra a Vigilancia, que no usa esa pantalla.
 * - solo => 'chat' | 'equipo' | 'compromisos' | 'sistemas' | 'superadmin': pantallas que no dependen de un permiso de módulo (ver App\Support\Tutorials).
 * - solo => 'chat' | 'equipo' | 'compromisos' | 'sistemas' | 'superadmin': pantallas que no dependen de un permiso de módulo (ver App\Support\Tutorials).
 * - pantallas: rutas separadas por "|" (acepta *) donde el botón "?" ofrece el video.
 */
return [
    'videos' => [
        'gen-01-entrar-y-cambiar-contrasena' => ['area' => 'Para todos', 'titulo' => 'Entrar y cambiar tu contraseña', 'segundos' => 64, 'permiso' => null, 'pantallas' => 'password.change'],
        'gen-02-pedir-soporte' => ['area' => 'Para todos', 'titulo' => 'Pedir soporte a Sistemas', 'segundos' => 53, 'permiso' => null, 'pantallas' => 'tickets.*'],
        'hacer-una-requisicion' => ['area' => 'Para todos', 'titulo' => 'Hacer una requisición', 'segundos' => 89, 'permiso' => null, 'vigilancia' => false, 'pantallas' => 'requisitions.index|requisitions.create'],
        'gen-04-directorio' => ['area' => 'Para todos', 'titulo' => 'Buscar a alguien en el directorio', 'segundos' => 40, 'permiso' => null, 'vigilancia' => false, 'pantallas' => 'directory.index'],
        'gen-05-chat' => ['area' => 'Para todos', 'titulo' => 'Usar el chat interno', 'segundos' => 46, 'permiso' => null, 'solo' => 'chat', 'pantallas' => 'chat.*'],
        'gen-06-paneles-y-pdf' => ['area' => 'Para todos', 'titulo' => 'Leer el panel de tu área y sacar el PDF', 'segundos' => 46, 'permiso' => null, 'vigilancia' => false, 'pantallas' => 'panels.*'],
        'gen-07-mi-equipo' => ['area' => 'Para todos', 'titulo' => 'Dar permisos a tu equipo', 'segundos' => 42, 'permiso' => null, 'solo' => 'equipo', 'pantallas' => 'team.*'],

        'vig-01-salida-y-entrada' => ['area' => 'Registro vehicular', 'titulo' => 'Registrar la salida y la entrada de un vehículo', 'segundos' => 67, 'permiso' => null, 'pantallas' => 'movements.*'],
        'vig-02-entrada-de-visitas' => ['area' => 'Registro vehicular', 'titulo' => 'Registrar visitas y proveedores', 'segundos' => 52, 'permiso' => null, 'pantallas' => 'vehicle-arrivals.*'],
        'vig-03-reporte-de-turno' => ['area' => 'Registro vehicular', 'titulo' => 'Imprimir el reporte de turno', 'segundos' => 42, 'permiso' => null, 'pantallas' => 'movements.shift-report'],
        'vig-04-conductores' => ['area' => 'Registro vehicular', 'titulo' => 'Dar de alta un conductor', 'segundos' => 45, 'permiso' => ['conductores', 'editar'], 'pantallas' => 'drivers.*'],
        'vig-05-alta-de-vehiculo' => ['area' => 'Registro vehicular', 'titulo' => 'Dar de alta un vehículo o equipo', 'segundos' => 49, 'permiso' => ['administracion', 'editar'], 'pantallas' => 'vehicles.*'],

        'rh-01-alta-de-personal' => ['area' => 'Recursos Humanos', 'titulo' => 'Dar de alta a un colaborador', 'segundos' => 59, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'personnel.*'],
        'rh-02-documentos-del-expediente' => ['area' => 'Recursos Humanos', 'titulo' => 'Subir documentos al expediente', 'segundos' => 50, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'personnel.index|hr-reports.files'],
        'rh-03-baja-y-reingreso' => ['area' => 'Recursos Humanos', 'titulo' => 'Dar de baja y reactivar', 'segundos' => 55, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'personnel.index|hr-reports.movements'],
        'rh-04-kardex-y-vacaciones' => ['area' => 'Recursos Humanos', 'titulo' => 'Capturar el kardex y las vacaciones', 'segundos' => 51, 'permiso' => ['rrhh', 'cardex'], 'pantallas' => 'cardex.index'],
        'rh-05-asistencia-y-turnos' => ['area' => 'Recursos Humanos', 'titulo' => 'Revisar la asistencia y asignar turnos', 'segundos' => 57, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'attendance.daily|attendance.shifts'],
        'rh-06-capacitacion-dc3' => ['area' => 'Recursos Humanos', 'titulo' => 'Registrar una capacitación e imprimir la DC-3', 'segundos' => 53, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'trainings.*'],
        'rh-07-reclutamiento' => ['area' => 'Recursos Humanos', 'titulo' => 'De la vacante a la contratación', 'segundos' => 62, 'permiso' => ['reclutamiento', 'capturar'], 'pantallas' => 'recruitment.index|recruitment.vacancies.*|recruitment.candidates.*'],
        'rh-08-pre-nomina' => ['area' => 'Recursos Humanos', 'titulo' => 'Capturar y enviar la pre-nómina', 'segundos' => 68, 'permiso' => ['prenomina', 'capturar'], 'pantallas' => 'presheets.*'],
        'rh-09-nomina-semanal' => ['area' => 'Recursos Humanos', 'titulo' => 'Preparar la nómina semanal', 'segundos' => 70, 'permiso' => ['nominas', 'calcular'], 'pantallas' => 'payroll.index|payroll.show|payroll.slip'],
        'rh-10-comedor' => ['area' => 'Recursos Humanos', 'titulo' => 'Registrar y consultar el comedor', 'segundos' => 46, 'permiso' => ['rrhh', 'ver'], 'pantallas' => 'comedor.records'],
        'rh-11-checador' => ['area' => 'Recursos Humanos', 'titulo' => 'Activar y usar el checador', 'segundos' => 70, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'attendance.devices'],
        'rh-12-reportes' => ['area' => 'Recursos Humanos', 'titulo' => 'Consultar los reportes de RH', 'segundos' => 54, 'permiso' => ['rrhh', 'ver'], 'pantallas' => 'hr-reports.*'],
        'rh-13-cargar-kardex' => ['area' => 'Recursos Humanos', 'titulo' => 'Cargar el kardex desde un archivo', 'segundos' => 50, 'permiso' => ['rrhh', 'cardex'], 'pantallas' => 'cardex.import.*'],
        'rh-14-examenes-medicos' => ['area' => 'Recursos Humanos', 'titulo' => 'Programar exámenes médicos', 'segundos' => 57, 'permiso' => ['reclutamiento', 'capturar'], 'pantallas' => 'recruitment.exams.*'],
        'rh-15-beneficiarios-y-nombramientos' => ['area' => 'Recursos Humanos', 'titulo' => 'Beneficiarios, nombramientos y hoja de expediente', 'segundos' => 54, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'personnel.index'],
        'rh-16-fecha-limite-pre-nomina' => ['area' => 'Recursos Humanos', 'titulo' => 'Recibir las pre-nóminas de las unidades', 'segundos' => 58, 'permiso' => ['prenomina', 'configurar'], 'pantallas' => 'presheets.index|presheets.settings'],
        'rh-17-configurar-nominas' => ['area' => 'Recursos Humanos', 'titulo' => 'Preparar a los trabajadores para la nómina', 'segundos' => 71, 'permiso' => ['nominas', 'configurar'], 'pantallas' => 'payroll.workers|payroll.settings'],
        'rh-18-bonos-y-descuentos-fijos' => ['area' => 'Recursos Humanos', 'titulo' => 'Bonos, descuentos fijos y préstamos', 'segundos' => 50, 'permiso' => ['nominas', 'calcular'], 'pantallas' => 'payroll.recurrings'],
        'rh-19-comparar-con-microsip' => ['area' => 'Recursos Humanos', 'titulo' => 'Comparar la nómina con Microsip', 'segundos' => 58, 'permiso' => ['nominas', 'calcular'], 'pantallas' => 'payroll.compare*'],
        'rh-20-catalogos-de-reclutamiento' => ['area' => 'Recursos Humanos', 'titulo' => 'Unidades, perfiles de puesto y tabuladores', 'segundos' => 53, 'permiso' => ['reclutamiento', 'catalogos'], 'pantallas' => 'recruitment.units.*|recruitment.profiles.*|recruitment.scales.*'],
        'rh-21-turnos-y-periodo' => ['area' => 'Recursos Humanos', 'titulo' => 'Crear turnos y revisar la asistencia por periodo', 'segundos' => 54, 'permiso' => ['rrhh', 'personal'], 'pantallas' => 'attendance.shifts|attendance.period'],

        'alm-01-vale-de-salida' => ['area' => 'Almacén', 'titulo' => 'Hacer un vale de salida', 'segundos' => 55, 'permiso' => ['almacen', 'salidas'], 'pantallas' => 'warehouse.movements|warehouse.exits.*'],
        'alm-02-recibir-un-pedido' => ['area' => 'Almacén', 'titulo' => 'Recibir un pedido de Compras', 'segundos' => 48, 'permiso' => ['almacen', 'entradas'], 'pantallas' => 'warehouse.receipts.*'],
        'alm-03-entrada-de-material' => ['area' => 'Almacén', 'titulo' => 'Registrar una entrada de material', 'segundos' => 49, 'permiso' => ['almacen', 'entradas'], 'pantallas' => 'warehouse.movements'],
        'alm-04-entrega-de-epp' => ['area' => 'Almacén', 'titulo' => 'Entregar equipo de protección', 'segundos' => 42, 'permiso' => ['almacen', 'salidas'], 'pantallas' => 'warehouse.epp.*'],
        'alm-05-traspasos' => ['area' => 'Almacén', 'titulo' => 'Enviar y recibir un traspaso', 'segundos' => 50, 'permiso' => ['almacen', 'salidas'], 'pantallas' => 'warehouse.transfers.*'],
        'alm-06-minimos-y-requisicion' => ['area' => 'Almacén', 'titulo' => 'Mínimos, máximos y requisición', 'segundos' => 47, 'permiso' => ['almacen', 'inventario'], 'pantallas' => 'warehouse.stock-alerts'],
        'alm-07-inventario-fisico' => ['area' => 'Almacén', 'titulo' => 'Hacer el inventario físico', 'segundos' => 49, 'permiso' => ['almacen', 'inventario'], 'pantallas' => 'warehouse.counts.*'],
        'alm-08-kardex-y-reportes' => ['area' => 'Almacén', 'titulo' => 'Consultar el kárdex y los reportes', 'segundos' => 41, 'permiso' => ['almacen', 'ver'], 'pantallas' => 'warehouse.kardex|warehouse.reports.*'],

        'com-01-cotizar-y-pedir' => ['area' => 'Compras', 'titulo' => 'Comparar cotizaciones y hacer el pedido', 'segundos' => 60, 'permiso' => ['compras', 'pedidos'], 'pantallas' => 'quotations.*|purchase-orders.*|requisitions.pending'],
        'com-02-proveedores' => ['area' => 'Compras', 'titulo' => 'Registrar y evaluar un proveedor', 'segundos' => 55, 'permiso' => ['compras', 'proveedores'], 'pantallas' => 'suppliers.*'],
        'com-03-pagos-a-proveedores' => ['area' => 'Compras', 'titulo' => 'Registrar un pago a proveedor', 'segundos' => 45, 'permiso' => ['compras', 'pagos'], 'pantallas' => 'supplier-payments.*'],
        'com-04-caja-chica' => ['area' => 'Compras', 'titulo' => 'Llevar la caja chica', 'segundos' => 46, 'permiso' => ['compras', 'caja_chica'], 'pantallas' => 'petty-cash.*'],

        'man-01-orden-de-trabajo' => ['area' => 'Mantenimiento', 'titulo' => 'Abrir y cerrar una orden de trabajo', 'segundos' => 62, 'permiso' => ['mantenimiento', 'reparaciones'], 'pantallas' => 'repairs.*'],
        'man-02-checklist-diario' => ['area' => 'Mantenimiento', 'titulo' => 'Hacer el checklist diario', 'segundos' => 55, 'permiso' => ['mantenimiento', 'checklist'], 'pantallas' => 'checklists.*|equipment-qr.show'],
        'man-03-preventivo' => ['area' => 'Mantenimiento', 'titulo' => 'Llevar el mantenimiento preventivo', 'segundos' => 58, 'permiso' => ['mantenimiento', 'preventivo'], 'pantallas' => 'preventive.*|maintenance-plans.*'],
        'man-04-combustible' => ['area' => 'Mantenimiento', 'titulo' => 'Registrar combustible y ver el rendimiento', 'segundos' => 46, 'permiso' => ['mantenimiento', 'combustible'], 'pantallas' => 'fluids.*|maintenance.fuel-efficiency'],
        'man-05-servicios-externos' => ['area' => 'Mantenimiento', 'titulo' => 'Mandar un equipo a servicio externo', 'segundos' => 46, 'permiso' => ['mantenimiento', 'servicios'], 'pantallas' => 'service-orders.*'],
        'man-06-componentes-y-llantas' => ['area' => 'Mantenimiento', 'titulo' => 'Controlar componentes mayores y llantas', 'segundos' => 53, 'permiso' => ['mantenimiento', 'componentes'], 'pantallas' => 'components.*|tires.*'],
        'man-07-indicadores-y-costos' => ['area' => 'Mantenimiento', 'titulo' => 'Ver indicadores y costo por equipo', 'segundos' => 46, 'permiso' => ['mantenimiento', 'ver'], 'pantallas' => 'maintenance.kpis|maintenance.costs'],

        'seg-01-recorrido-y-anomalias' => ['area' => 'Seguridad', 'titulo' => 'Registrar un recorrido y cerrar una anomalía', 'segundos' => 47, 'permiso' => ['seguridad', 'recorridos'], 'pantallas' => 'safety.inspections.*|safety.pending'],
        'seg-02-permiso-de-trabajo' => ['area' => 'Seguridad', 'titulo' => 'Autorizar un permiso de trabajo', 'segundos' => 57, 'permiso' => ['seguridad', 'permisos'], 'pantallas' => 'safety.permits.*'],
        'seg-03-accidente-o-incidente' => ['area' => 'Seguridad', 'titulo' => 'Registrar un accidente o incidente', 'segundos' => 52, 'permiso' => ['seguridad', 'accidentes'], 'pantallas' => 'safety.incidents.*|safety.pending'],

        'lab-01-pruebas-de-resistencia' => ['area' => 'Laboratorio', 'titulo' => 'Registrar una prueba de resistencia', 'segundos' => 52, 'permiso' => ['laboratorio', 'capturar'], 'pantallas' => 'lab.*'],

        'pro-01-produccion-diaria' => ['area' => 'Producción', 'titulo' => 'Capturar la producción del día', 'segundos' => 46, 'permiso' => ['produccion', 'bitacora'], 'pantallas' => 'production.*'],
        'pro-02-colados' => ['area' => 'Producción', 'titulo' => 'Registrar un colado y su cobro', 'segundos' => 46, 'permiso' => ['produccion', 'colados'], 'pantallas' => 'pours.*'],

        'des-01-avance-de-obra' => ['area' => 'Desarrollo', 'titulo' => 'Registrar el avance de obra', 'segundos' => 46, 'permiso' => ['desarrollo', 'capturar'], 'pantallas' => 'mine.index|mine.create|mine.edit'],

        'cli-01-consulta' => ['area' => 'Clínica', 'titulo' => 'Registrar una consulta', 'segundos' => 52, 'permiso' => ['clinica', 'capturar'], 'pantallas' => 'clinic.consultations.*'],
        'cli-02-medicamentos' => ['area' => 'Clínica', 'titulo' => 'Controlar los medicamentos', 'segundos' => 48, 'permiso' => ['clinica', 'medicamentos'], 'pantallas' => 'clinic.medicines.*'],
        'cli-03-historial-clinico' => ['area' => 'Clínica', 'titulo' => 'Hacer un historial clínico', 'segundos' => 51, 'permiso' => ['clinica', 'capturar'], 'pantallas' => 'clinic.index|clinic.create|clinic.show|clinic.edit|clinic.periodic'],

        'cmp-01-dar-avance' => ['area' => 'Compromisos', 'titulo' => 'Dar avance a un compromiso', 'segundos' => 48, 'permiso' => null, 'solo' => 'compromisos', 'pantallas' => 'commitments.index|commitments.show'],
        'cmp-02-cargar-concentrado' => ['area' => 'Compromisos', 'titulo' => 'Cargar el concentrado del día', 'segundos' => 52, 'permiso' => ['compromisos', 'administrar'], 'pantallas' => 'commitments.import'],

        'pry-01-proyectos' => ['area' => 'Proyectos', 'titulo' => 'Llevar el avance de un proyecto', 'segundos' => 50, 'permiso' => ['proyectos', 'capturar'], 'pantallas' => 'projects.index|projects.show'],

        'ger-01-panel-de-gerencia' => ['area' => 'Gerencia', 'titulo' => 'Leer el Panel de Gerencia', 'segundos' => 40, 'permiso' => ['gerencia', 'ver'], 'pantallas' => 'management.index'],

        'sis-01-atender-tickets' => ['area' => 'Sistemas', 'titulo' => 'Atender los tickets de soporte', 'segundos' => 45, 'permiso' => null, 'solo' => 'sistemas', 'pantallas' => 'it-services.*'],
        'sis-02-resguardo-de-equipo' => ['area' => 'Sistemas', 'titulo' => 'Entregar un equipo en resguardo', 'segundos' => 60, 'permiso' => null, 'solo' => 'sistemas', 'pantallas' => 'equipment-custodies.index'],
        'sis-03-consumibles' => ['area' => 'Sistemas', 'titulo' => 'Controlar tóner y cartuchos', 'segundos' => 42, 'permiso' => null, 'solo' => 'sistemas', 'pantallas' => 'it-consumables.*'],
        'sis-04-detectores' => ['area' => 'Sistemas', 'titulo' => 'Registrar fallas de detectores', 'segundos' => 45, 'permiso' => null, 'solo' => 'sistemas', 'pantallas' => 'detector-failures.*'],

        'cfg-01-invitar-y-aceptar' => ['area' => 'Configuración', 'titulo' => 'Invitar usuarios y aceptar su registro', 'segundos' => 63, 'permiso' => null, 'solo' => 'superadmin', 'pantallas' => 'user-invitations.*'],
        'cfg-02-usuarios-y-permisos' => ['area' => 'Configuración', 'titulo' => 'Crear usuarios y dar permisos', 'segundos' => 57, 'permiso' => null, 'solo' => 'superadmin', 'pantallas' => 'users.*'],
        'cfg-03-notificaciones' => ['area' => 'Configuración', 'titulo' => 'Elegir quién recibe los avisos', 'segundos' => 45, 'permiso' => null, 'solo' => 'superadmin', 'pantallas' => 'notification-settings.*'],
        'cfg-04-bitacora' => ['area' => 'Configuración', 'titulo' => 'Consultar la bitácora', 'segundos' => 35, 'permiso' => null, 'solo' => 'superadmin', 'pantallas' => 'audit-logs.*'],
        'gen-03-registrarse-con-invitacion' => ['area' => 'Configuración', 'titulo' => 'Registrarte con una invitación (para enviar a los invitados)', 'segundos' => 47, 'permiso' => null, 'solo' => 'superadmin', 'pantallas' => 'user-invitations.*'],
    ],
];
