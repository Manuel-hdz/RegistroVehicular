<?php

namespace App\Support;

use App\Models\Commitment;
use App\Models\ItService;
use App\Models\User;
use App\Models\UserInvitation;

/**
 * Menú lateral del sistema: grupos por módulo con sus opciones, ya filtrados por los permisos del usuario.
 * Una opción: [ruta, etiqueta, icono, rutas que la marcan activa]. El layout pinta el menú, el buscador
 * y la ruta de ubicación ("Mantenimiento › Preventivo") desde aquí.
 */
class Navigation
{
    /** @return array<int, array{key: string, label: string, icon: string, items: array<int, array{route: string, label: string, icon: string, active: array, badge?: int}>}> */
    public static function for(?User $user): array
    {
        if (! $user) {
            return [];
        }
        $item = fn (string $route, string $label, string $icon, array $active = []) => ['route' => $route, 'label' => $label, 'icon' => $icon,
            'active' => $active ?: [$route]];
        // Sin la migración 118 (minutos entre desplegar y migrar) el contador queda en 0 en vez de tirar todas las pantallas.
        $count = fn (array $where) => rescue(fn () => ItService::where($where)->count(), 0, false);
        $tickets = ['badge' => $count(['requester_id' => $user->id, 'requester_unread' => true])]
            + $item('tickets.index', 'Soporte de Sistemas', 'bi-life-preserver', ['tickets.*']);
        if ($user->isGuard()) {
            return [['key' => 'vehicular', 'label' => 'Registro vehicular', 'icon' => 'bi-arrow-left-right', 'items' => array_values(array_filter([
                $item('movements.create', 'Registrar salida', 'bi-box-arrow-right', ['movements.create']),
                $item('vehicle-arrivals.create', 'Entrada sin salida previa', 'bi-box-arrow-in-left'),
                $item('movements.index', 'Movimientos', 'bi-arrow-left-right', ['movements.index', 'movements.checkin.form']),
                $item('movements.shift-report', 'Reporte de turno', 'bi-printer'),
                $tickets,
                $item('tutorials.index', 'Tutoriales', 'bi-play-btn', ['tutorials.*']),
                $user->canUseChat() ? $item('chat.index', 'Chat', 'bi-chat-dots', ['chat.*']) : null,
            ]))]];
        }
        $warehouse = $user->canAccessSection('almacen');
        $purchases = $user->canAccessModule('compras');

        $groups = [
            ['key' => 'inicio', 'label' => 'Inicio', 'icon' => 'bi-house-door', 'items' => [
                $user->canAccessSection('gerencia') ? $item('management.index', 'Panel de Gerencia', 'bi-bar-chart-line') : null,
                $item('requisitions.index', 'Requisiciones', 'bi-clipboard-check', ['requisitions.index', 'requisitions.create', 'requisitions.show', 'requisitions.edit']),
                $tickets,
                $item('directory.index', 'Directorio', 'bi-person-rolodex'),
                $item('tutorials.index', 'Tutoriales', 'bi-play-btn', ['tutorials.*']),
                $user->canUseChat() ? $item('chat.index', 'Chat', 'bi-chat-dots', ['chat.*']) : null,
                $user->managedTeamModules() ? $item('team.index', 'Mi equipo', 'bi-people', ['team.*']) : null,
            ]],
            ['key' => 'vehicular', 'label' => 'Registro vehicular', 'icon' => 'bi-arrow-left-right', 'items' => [
                $item('public.dashboard', 'Panel', 'bi-speedometer2'),
                $item('movements.index', 'Movimientos', 'bi-arrow-left-right', ['movements.index', 'movements.create', 'movements.checkin.form', 'movements.edit', 'vehicle-arrivals.create']),
                $item('movements.shift-report', 'Reporte de turno', 'bi-printer'),
                $user->canPerform('administracion', 'salidas') ? $item('departures.index', 'Salidas', 'bi-box-arrow-up-right', ['departures.*']) : null,
                $user->canAccessSection('conductores') ? $item('drivers.index', 'Conductores', 'bi-person-vcard', ['drivers.*']) : null,
                $user->canAccessSection('administracion') ? $item('vehicles.index', 'Vehículos', 'bi-truck', ['vehicles.*']) : null,
            ]],
            $user->canAccessSection('mantenimiento') ? ['key' => 'mantenimiento', 'label' => 'Mantenimiento', 'icon' => 'bi-tools', 'items' => [
                $item('panels.mantenimiento', 'Panel', 'bi-speedometer2'),
                $item('maintenance.index', 'Tablero de unidades', 'bi-grid-3x3-gap', ['maintenance.index', 'maintenance.update', 'service-orders.equipment', 'equipment-qr.show']),
                $item('equipment-qr.scan', 'Escanear QR', 'bi-qr-code-scan', ['equipment-qr.scan']),
                $item('checklists.index', 'Checklist diario', 'bi-clipboard2-check', ['checklists.*']),
                $item('components.index', 'Componentes mayores', 'bi-gear-wide-connected', ['components.*']),
                $item('tires.index', 'Llantas', 'bi-circle', ['tires.*']),
                $item('equipment-qr.labels', 'Etiquetas QR', 'bi-qr-code', ['equipment-qr.labels']),
                $item('preventive.index', 'Preventivo', 'bi-speedometer', ['preventive.*', 'maintenance-plans.*']),
                $item('service-orders.index', 'Servicios externos', 'bi-building-gear', ['service-orders.*']),
                $item('repairs.index', 'Órdenes de trabajo', 'bi-clipboard2-pulse', ['repairs.*']),
                $item('maintenance.kpis', 'Indicadores', 'bi-graph-up-arrow', ['maintenance.kpis']),
                $item('maintenance.costs', 'Costo por equipo', 'bi-cash-stack', ['maintenance.costs']),
                $item('failure-codes.index', 'Códigos de falla', 'bi-tags', ['failure-codes.*']),
                $item('fluids.index', 'Combustible', 'bi-fuel-pump', ['fluids.*']),
                $item('maintenance.fuel-efficiency', 'Rendimiento de combustible', 'bi-speedometer2', ['maintenance.fuel-efficiency']),
                $item('maintenance.backlog.index', 'Backlog', 'bi-list-check', ['maintenance.backlog.*']),
                $item('mechanics.index', 'Mecánicos', 'bi-wrench-adjustable-circle', ['mechanics.*']),
                $item('parts.index', 'Refacciones', 'bi-gear-wide-connected', ['parts.*']),
                $item('vehicles.index', 'Consulta de unidades', 'bi-truck', ['vehicles.*']),
                $item('requisitions.pending', 'Pendientes', 'bi-hourglass-split'),
            ]] : null,
            // Las unidades solo tienen Reclutamiento y Pre-nómina (y quien paga, Nóminas): ven el grupo con esas opciones.
            ! $user->canAccessSection('rrhh') && ($user->canAccessSection('reclutamiento') || $user->canAccessSection('prenomina') || $user->canAccessSection('nominas')) ? ['key' => 'rrhh', 'label' => 'Recursos Humanos', 'icon' => 'bi-people', 'items' => [
                $user->canAccessSection('reclutamiento') ? $item('recruitment.index', 'Reclutamiento', 'bi-person-plus', ['recruitment.*']) : null,
                $user->canAccessSection('prenomina') ? $item('presheets.index', 'Pre-nómina', 'bi-clipboard-check', ['presheets.*']) : null,
                $user->canAccessSection('nominas') ? $item('payroll.index', 'Nóminas', 'bi-cash-coin', ['payroll.*']) : null,
            ]] : null,
            $user->canAccessSection('rrhh') ? ['key' => 'rrhh', 'label' => 'Recursos Humanos', 'icon' => 'bi-people', 'items' => [
                $item('panels.rrhh', 'Panel', 'bi-speedometer2'),
                $item('personnel.index', 'Personal', 'bi-person-lines-fill', ['personnel.*', 'hr.*']),
                $user->canAccessSection('reclutamiento') ? $item('recruitment.index', 'Reclutamiento', 'bi-person-plus', ['recruitment.*']) : null,
                $user->canAccessSection('prenomina') ? $item('presheets.index', 'Pre-nómina', 'bi-clipboard-check', ['presheets.*']) : null,
                $user->canAccessSection('nominas') ? $item('payroll.index', 'Nóminas', 'bi-cash-coin', ['payroll.*']) : null,
                $item('attendance.daily', 'Asistencia', 'bi-fingerprint', ['attendance.daily', 'attendance.period']),
                $item('attendance.shifts', 'Turnos', 'bi-clock', ['attendance.shifts']),
                $item('attendance.devices', 'Checador', 'bi-phone', ['attendance.devices*']),
                $item('cardex.index', 'Kardex', 'bi-calendar3-week', ['cardex.index']),
                $item('trainings.index', 'Capacitaciones', 'bi-mortarboard', ['trainings.*']),
                $item('comedor.records', 'Comedor', 'bi-cup-hot', ['comedor.*']),
                $item('hr-reports.files', 'Reportes', 'bi-bar-chart', ['hr-reports.*']),
                $item('cardex.import.index', 'Cargar documentos', 'bi-file-earmark-arrow-up', ['cardex.import.*']),
            ]] : null,
            $user->canAccessSection('seguridad') ? ['key' => 'seguridad', 'label' => 'Seguridad', 'icon' => 'bi-cone-striped', 'items' => [
                $item('panels.seguridad', 'Panel', 'bi-speedometer2'),
                $item('safety.pending', 'Pendientes', 'bi-list-check'),
                $item('safety.inspections.index', 'Recorridos', 'bi-signpost-2', ['safety.inspections.*']),
                $item('safety.permits.index', 'Permisos de trabajo', 'bi-clipboard-check', ['safety.permits.*']),
                $item('safety.incidents.index', 'Accidentes e incidentes', 'bi-exclamation-octagon', ['safety.incidents.*']),
            ]] : null,
            $user->canAccessSection('laboratorio') ? ['key' => 'laboratorio', 'label' => 'Laboratorio', 'icon' => 'bi-eyedropper', 'items' => [
                $item('panels.laboratorio', 'Panel', 'bi-speedometer2'),
                $item('lab.index', 'Pruebas de resistencia', 'bi-bar-chart-steps', ['lab.*']),
            ]] : null,
            $user->canAccessSection('produccion') ? ['key' => 'produccion', 'label' => 'Producción', 'icon' => 'bi-bricks', 'items' => [
                $item('panels.produccion', 'Panel', 'bi-speedometer2'),
                $item('production.index', 'Producción diaria', 'bi-graph-up', ['production.*']),
                $item('pours.index', 'Colados', 'bi-truck', ['pours.*']),
            ]] : null,
            $user->canAccessSection('desarrollo') ? ['key' => 'desarrollo', 'label' => 'Desarrollo', 'icon' => 'bi-minecart-loaded', 'items' => [
                $item('panels.desarrollo', 'Panel', 'bi-speedometer2'),
                $item('mine.index', 'Avance de obra', 'bi-signpost-split', ['mine.index', 'mine.create', 'mine.edit']),
                $item('mine.estimates', 'Estimaciones topografía', 'bi-rulers', ['mine.estimates']),
            ]] : null,
            $user->canAccessSection('clinica') ? ['key' => 'clinica', 'label' => 'Clínica', 'icon' => 'bi-heart-pulse', 'items' => [
                $item('panels.clinica', 'Panel', 'bi-speedometer2'),
                $item('clinic.consultations.index', 'Consultas', 'bi-clipboard2-pulse', ['clinic.consultations.*']),
                $item('clinic.medicines.index', 'Medicamentos', 'bi-capsule', ['clinic.medicines.*']),
                $item('clinic.index', 'Historiales clínicos', 'bi-file-medical', ['clinic.index', 'clinic.create', 'clinic.show', 'clinic.edit']),
                $item('clinic.periodic', 'Periódicos', 'bi-calendar-check', ['clinic.periodic']),
                $item('clinic.companies.index', 'Empresas externas', 'bi-building', ['clinic.companies.*']),
                $item('clinic.doctors.index', 'Médico designado', 'bi-person-badge', ['clinic.doctors.*']),
                $item('clinic.reports', 'Reportes', 'bi-bar-chart', ['clinic.reports']),
            ]] : null,
            $warehouse ? ['key' => 'almacen', 'label' => 'Almacén', 'icon' => 'bi-box-seam', 'items' => [
                $item('panels.almacen', 'Panel', 'bi-speedometer2'),
                $item('warehouse.movements', 'Entradas y salidas', 'bi-arrow-left-right'),
                $user->canPerform('almacen', 'salidas') ? $item('warehouse.epp.create', 'Entrega de EPP', 'bi-shield-check') : null,
                $item('warehouse.receipts.index', 'Recepción de pedidos', 'bi-box-arrow-in-down', ['warehouse.receipts.*']),
                $item('warehouse.transfers.index', 'Traspasos', 'bi-truck', ['warehouse.transfers.*']),
                $item('warehouse.inventory', 'Inventario', 'bi-boxes'),
                $item('warehouse.counts.index', 'Inventario físico', 'bi-clipboard-check', ['warehouse.counts.*']),
                $item('warehouse.stock-alerts', 'Mínimos y máximos', 'bi-exclamation-triangle'),
                $item('warehouse.valuation', 'Inventario valorizado', 'bi-cash-stack'),
                $item('warehouse.idle', 'Sin movimiento', 'bi-hourglass'),
                $item('warehouse.kardex', 'Kárdex', 'bi-journal-text'),
                $item('warehouse.entry-report', 'Entradas por periodo', 'bi-calendar-range'),
                $item('warehouse.exit-costs', 'Costo de salidas', 'bi-receipt-cutoff'),
                $item('warehouse.reports.index', 'Reportes', 'bi-clipboard-data', ['warehouse.reports.*']),
                $item('warehouse.labels', 'Etiquetas', 'bi-upc-scan'),
                $item('warehouse.legacy-history', 'Historial de SISAD', 'bi-clock-history'),
                $user->canAccessSection('refacciones') ? $item('parts.index', 'Refacciones', 'bi-gear-wide-connected', ['parts.*']) : null,
                $item('requisitions.pending', 'Pendientes', 'bi-hourglass-split'),
            ]] : null,
            $user->canAccessSection('compras') ? ['key' => 'compras', 'label' => 'Compras', 'icon' => 'bi-bag-check', 'items' => [
                $item('panels.compras', 'Panel', 'bi-speedometer2'),
                $item('requisitions.pending', 'Pendientes', 'bi-hourglass-split', ['requisitions.pending', 'quotations.*']),
                $purchases ? $item('purchase-orders.index', 'Pedidos', 'bi-receipt', ['purchase-orders.*']) : null,
                $purchases && ! $user->canAccessSection('mantenimiento') ? $item('service-orders.index', 'Servicios externos', 'bi-building-gear', ['service-orders.*']) : null,
                $purchases ? $item('suppliers.index', 'Proveedores', 'bi-shop', ['suppliers.*']) : null,
                $purchases ? $item('supplier-payments.payables', 'Pagos', 'bi-cash-stack', ['supplier-payments.*']) : null,
                $purchases ? $item('petty-cash.index', 'Caja chica', 'bi-wallet2', ['petty-cash.*']) : null,
            ]] : null,
            Commitment::hasAccess($user) ? ['key' => 'compromisos', 'label' => 'Compromisos', 'icon' => 'bi-check2-square', 'items' => [
                $item('panels.compromisos', 'Panel', 'bi-speedometer2'),
                $item('commitments.index', 'Compromisos', 'bi-list-check', ['commitments.index', 'commitments.show']),
                $user->canAccessSection('compromisos') ? $item('commitments.minutes', 'Minutas', 'bi-journal-text', ['commitments.minutes', 'commitments.minute']) : null,
                $user->canPerform('compromisos', 'administrar') ? $item('commitments.import', 'Cargar concentrado', 'bi-upload', ['commitments.import', 'commitments.preview']) : null,
            ]] : null,
            $user->canAccessSection('proyectos') ? ['key' => 'proyectos', 'label' => 'Proyectos', 'icon' => 'bi-kanban', 'items' => [
                $item('projects.index', 'Proyectos', 'bi-list-task', ['projects.*']),
            ]] : null,
            // Herramientas del departamento de Sistemas.
            $user->isSystemsUser() && $user->canAccessSection('configuracion') ? ['key' => 'sistemas', 'label' => 'Sistemas', 'icon' => 'bi-pc-display', 'items' => [
                $item('panels.sistemas', 'Panel', 'bi-speedometer2'),
                ['badge' => $count(['it_unread' => true])] + $item('it-services.index', 'Servicios y tickets', 'bi-headset', ['it-services.*']),
                $item('detector-failures.index', 'Detectores', 'bi-activity', ['detector-failures.*']),
                $item('equipment-custodies.index', 'Resguardo de equipos', 'bi-laptop', ['equipment-custodies.*']),
                $item('it-consumables.index', 'Consumibles', 'bi-printer', ['it-consumables.*']),
                $item('tailscale.index', 'Tailscale', 'bi-diagram-3', ['tailscale.*']),
                $item('starlink.index', 'Starlink', 'bi-broadcast-pin', ['starlink.*']),
            ]] : null,
            // Configuración del sistema: solo superadmin.
            $user->role === 'superadmin' ? ['key' => 'configuracion', 'label' => 'Configuración', 'icon' => 'bi-gear', 'items' => [
                $item('users.index', 'Usuarios', 'bi-person-gear', ['users.*']),
                ['badge' => UserInvitation::pendingCount()] + $item('user-invitations.index', 'Invitaciones y solicitudes', 'bi-person-plus', ['user-invitations.*']),
                $item('notification-settings.index', 'Notificaciones', 'bi-bell', ['notification-settings.*']),
                $item('chat-settings.index', 'Chat interno', 'bi-chat-square-text', ['chat-settings.*']),
                $item('assistant-settings.index', 'Asistente de ayuda', 'bi-robot', ['assistant-settings.*']),
                $item('cost-centers.index', 'Centros de costos', 'bi-diagram-3', ['cost-centers.*']),
                $item('vacation-policies.index', 'Tabla de vacaciones', 'bi-calendar-heart', ['vacation-policies.*']),
                $item('bulk-imports.index', 'Cargas masivas', 'bi-file-earmark-spreadsheet', ['bulk-imports.*']),
                $item('audit-logs.index', 'Bitácora del sistema', 'bi-journal-text', ['audit-logs.*']),
                $item('records.index', 'Eliminar registros', 'bi-trash', ['records.*']),
            ]] : null,
        ];

        $groups = array_map(fn (array $group) => ['items' => array_values(array_filter($group['items']))] + $group, array_filter($groups));

        return array_values(array_filter($groups, fn (array $group) => $group['items'] !== []));
    }

    /**
     * El grupo y la opción de la página actual, para abrir su grupo en el menú y mostrar la ubicación.
     * Una opción que está en varios grupos (Pendientes, Refacciones, Vehículos) se muestra en el grupo
     * desde donde se abrió ($preferred, la cookie nav_group); si no, en el primero que la tenga.
     */
    public static function current(array $groups, ?string $preferred = null): array
    {
        usort($groups, fn (array $a, array $b) => ($b['key'] === $preferred) <=> ($a['key'] === $preferred));
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                if (request()->routeIs(...$item['active'])) {
                    return ['group' => $group, 'item' => $item];
                }
            }
        }

        return ['group' => null, 'item' => null];
    }
}
