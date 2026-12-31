<?php

/*
 * Videotutoriales del menú Inicio › Tutoriales. La clave es el nombre del archivo sin .mp4.
 * Los videos NO van en el repositorio: el superadministrador los sube en esa misma pantalla y quedan en storage/app/private/tutoriales.
 *
 * - permiso: [módulo, acción] de config/modules.php; solo lo ve quien puede hacer esa acción. null = cualquier usuario con sesión.
 * - vigilancia => false: no se muestra a Vigilancia, que no usa esa pantalla.
 * - pantallas: rutas separadas por "|" (acepta *) donde el botón "?" ofrece el video.
 */
return [
    'videos' => [
        'gen-01-entrar-y-cambiar-contrasena' => ['area' => 'Para todos', 'titulo' => 'Entrar y cambiar tu contraseña', 'segundos' => 64, 'permiso' => null, 'pantallas' => 'password.change'],
        'gen-02-pedir-soporte' => ['area' => 'Para todos', 'titulo' => 'Pedir soporte a Sistemas', 'segundos' => 53, 'permiso' => null, 'pantallas' => 'tickets.*'],
        'hacer-una-requisicion' => ['area' => 'Para todos', 'titulo' => 'Hacer una requisición', 'segundos' => 89, 'permiso' => null, 'vigilancia' => false, 'pantallas' => 'requisitions.index|requisitions.create'],

        'vig-01-salida-y-entrada' => ['area' => 'Registro vehicular', 'titulo' => 'Registrar la salida y la entrada de un vehículo', 'segundos' => 67, 'permiso' => null, 'pantallas' => 'movements.*'],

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

        'com-01-cotizar-y-pedir' => ['area' => 'Compras', 'titulo' => 'Comparar cotizaciones y hacer el pedido', 'segundos' => 60, 'permiso' => ['compras', 'pedidos'], 'pantallas' => 'quotations.*|purchase-orders.*|requisitions.pending'],

        'man-01-orden-de-trabajo' => ['area' => 'Mantenimiento', 'titulo' => 'Abrir y cerrar una orden de trabajo', 'segundos' => 62, 'permiso' => ['mantenimiento', 'reparaciones'], 'pantallas' => 'repairs.*'],
        'man-02-checklist-diario' => ['area' => 'Mantenimiento', 'titulo' => 'Hacer el checklist diario', 'segundos' => 55, 'permiso' => ['mantenimiento', 'checklist'], 'pantallas' => 'checklists.*|equipment-qr.show'],

        'seg-01-recorrido-y-anomalias' => ['area' => 'Seguridad', 'titulo' => 'Registrar un recorrido y cerrar una anomalía', 'segundos' => 47, 'permiso' => ['seguridad', 'recorridos'], 'pantallas' => 'safety.inspections.*|safety.pending'],
    ],
];
