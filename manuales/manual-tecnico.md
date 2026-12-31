# Manual técnico — Sistema de Administración Integral

**Concreto Lanzado de Fresnillo MARCA** · Borrador · Última revisión: 31/12/2026

> Se actualiza en el mismo commit que el cambio que describe: módulo nuevo, migración, variable de `.env`,
> comando, tarea programada o cambio de despliegue. **No escribas aquí contraseñas, llaves, IP ni usuarios
> de servidor**: solo el nombre de la variable y dónde vive.

---

## 1. Resumen

Sistema web que unifica Registro Vehicular y el sistema anterior **SISAD** (PHP/MySQL en la red interna) en una sola aplicación Laravel por módulos. Se publica en Hostinger (`clfmarca.com`).

| Pieza | Versión / detalle |
|---|---|
| Repositorio | `Manuel-hdz/sistema-integral-marca` en GitHub (hasta el 31/12/2026 se llamó `RegistroVehicular`) |
| Lenguaje | PHP 8.3 (mínimo 8.2) |
| Framework | Laravel 12 |
| Base de datos | MariaDB en producción; SQLite en pruebas |
| Interfaz | Blade, Bootstrap 5.3, Bootstrap Icons; sin compilación de JS |
| Correo | Microsoft Graph (mailer `graph`) desde la cuenta de Sistemas |
| Pruebas | PHPUnit (`php artisan test`), `RefreshDatabase` |
| Zona horaria / idioma | `America/Mexico_City`; `APP_LOCALE=en` en producción |

## 2. Estructura del proyecto

```
app/Http/Controllers     Un controlador por pantalla o flujo (p. ej. SafetyPendingController)
app/Http/Controllers/Concerns   Rasgos compartidos (ManagesWarehouseEntries: almacén del usuario, entregas)
app/Http/Middleware      Sesión única, permisos, bitácora, cabeceras y avisos (ver §3)
app/Models               Modelos Eloquent; reglas del dominio cerca del modelo (Concerns/HasMonthlyFolio: folios por mes)
app/Services             Lógica de negocio reutilizable (WarehouseStock, WarehouseCosting, PreventiveSchedule, MaintenanceCost, SystemAudit,
                         AttendanceCalculator, VacationAccrualService, Payroll/, Sisad/) y clientes externos (HelpAssistant, MicrosoftDirectory, TailscaleNetwork)
app/Support              Navigation (menú), Signature (firmas PNG), FindingAlert (avisos por correo), XlsxFile (Excel), AuthorizationForm (Word),
                         PresheetDeadline, Recruitment, MedicalExamForm (formato clínico), MigrationSchemaInspector
app/Console/Commands     Comandos artisan (importaciones de SISAD, respaldos, avisos)
app/Mail                 Correos y GraphTransport
config/modules.php       Catálogo de módulos, departamentos y acciones (permisos)
config/ayuda.php         Guías del botón ? por nombre de ruta
config/nomina.php        Tarifas de ISR, cuotas del IMSS y horas dobles por año
config/compras.php       Datos de la empresa e IVA de los pedidos
config/sisad.php         Equivalencias de usuarios, departamentos y años para la migración de SISAD
database/migrations      Numeradas NNN_fecha_nombre.php
resources/views          Vistas Blade por módulo; partials/ para piezas compartidas
routes/web.php           Todas las rutas web
tests/Feature            Pruebas por módulo
scripts/                 avisar-despliegue.ps1 (aviso sonoro del despliegue)
tools/starlink/          Agente que corre en la PC de cada sitio y su LEEME
manuales/                Estos manuales (bloqueados por web)
Equipos/                 Aplicación anterior; solo redirige los QR viejos al sistema
```

## 3. Permisos

Definidos en `config/modules.php` y evaluados en `App\Models\User`:

- `canAccessModule($modulo)`, `canPerform($modulo, $accion)`, `canAccessSection($seccion)`.
- Middleware de rutas: `section:<modulo>` para ver, `module:<modulo>,<acción>` para modificar.
- Los demás middleware, en orden de uso: `SecurityHeaders` (todas las respuestas), `AuditRequest` (bitácora de peticiones; `QUIET_ROUTES` la omite), `RequirePasswordChange` (obliga a cambiar la contraseña temporal), `SendPresheetReminders` (avisos de pre-nómina), `SingleSession` (una sesión por usuario), `impersonation-preview` (vista como otro usuario), `chat`, `role:<rol>` y `SystemsOnly`.
- **Vista como otro usuario** (`impersonation.start` / `impersonation.stop`, solo superadmin): el usuario elegido se guarda en la sesión y cambia el usuario de la petición. Todo lo que no sea `GET` responde 403: es solo de lectura.
- Módulos del catálogo: `almacen`, `compras`, `rrhh`, `reclutamiento`, `prenomina`, `nominas`, `conductores`, `mantenimiento`, `administracion` (Vehículos y salidas), `clinica`, `seguridad`, `laboratorio`, `produccion`, `desarrollo`, `gerencia`, `compromisos`, `proyectos` y `configuracion` (Sistemas). `shared_sections` abre una pantalla a dos módulos. Las acciones de cada uno están en el manual de usuario, §2.
- **Mi equipo** (`TeamPermissionController`): el administrador de área reparte las acciones de su módulo sin entrar a Configuración.
- Sistemas y SuperAdmin: todo. Administrador: su módulo completo. Auxiliar: acciones en `users.module_actions`. Gerencia: consulta todo menos Sistemas y Configuración.
- Menú **Sistemas** (`panels.sistemas`, `it-services.*`, `detector-failures.*`, `equipment-custodies.*`, `it-consumables.*`, `tailscale.*`, `starlink.*`): middleware `section:configuracion` + `SystemsOnly` (departamento Sistemas o superadmin). La clave del módulo sigue siendo `configuracion` (etiqueta "Sistemas") por los permisos guardados; las URL siguen bajo `/configuracion/` porque hay enlaces en correos ya enviados.
- Menú **Configuración** (usuarios, notificaciones, chat, asistente, centros de costos, tabla de vacaciones, cargas masivas, bitácora, eliminar registros): `role:superadmin`.
- Módulos `confidential` (Clínica, Compromisos, Nóminas): solo SuperAdmin, el departamento dueño del módulo o permiso explícito. Nóminas no tiene departamento dueño.
- Cuentas iniciales (`InitialSeeder`): la contraseña se genera al azar al crear la cuenta, se muestra una sola vez en la consola y se debe cambiar al entrar. Volver a correrlo no cambia ni reactiva cuentas existentes. Nunca escribas contraseñas en el código: el repositorio es público.
- El menú (`App\Support\Navigation::for`) ya filtra por permisos: **una pantalla nueva necesita ruta, permiso y opción de menú**.

## 4. Módulos y piezas clave

| Módulo | Controladores / servicios principales | Notas |
|---|---|---|
| Registro vehicular | `MovementController`, `VehicleController`, `DriverController` | Vigilancia solo ve movimientos. Fotos en disco privado; el input usa `capture="environment"` (cámara en tablet, explorador en PC). `movements/partials/photo-picker` agrega en PC (puntero fino) el botón de cámara con `getUserMedia`: pide HTTPS o localhost, suma cada toma al mismo input y recuerda la cámara en `localStorage` (`movimientos_camara`). `out_recorded_at` / `in_recorded_at` (migración 109) guardan cuándo se capturó; `Movement::lateCapture()` marca lo capturado más de `LATE_MINUTES` (30) después de `departed_at` / `arrived_at`. Movimientos anteriores a la migración no se marcan. Las fotos de salida y del pase están en `movement_photos` (migraciones 121, que se publica antes que el código, y 122, que copia las fotos anteriores; `movements.photo_out_path` ya no se usa y se conserva para poder volver atrás; `MovementPhoto`, `kind` = `salida` o `pase`, topes en `LIMITS`); se agregan al registrar la salida y se agregan o quitan en `movements.edit` (SuperAdmin). Las fotos de entrada son `kind` = `entrada`; la migración 126 copió las anteriores y `movements.photo_in_path` ya no se usa (se conserva para poder volver atrás). Los topes de `LIMITS` suman 20, el máximo de archivos de PHP por envío. |
| Conductores temporales | `conductores:alta-temporal [--sin=CENTRO] [--aplicar]` (`AddTemporaryDrivers`) | Da de alta como conductor al personal activo que no lo es, con `license` y `license_expires_at` vacíos (= «falta registro»; se cuentan en `Driver::licenseAlerts()['missing']` y se filtran con `drivers.index?licencia=falta`). Sin `--aplicar` solo simula; se puede repetir para los ingresos nuevos. `Personnel::syncDriverLicense()` no los desactiva al guardar un expediente con la licencia vacía. |
| Avisos de hallazgos por correo | `App\Support\FindingAlert`, `FindingAlertMail`, `NotificationSettingsController` | Destinatarios en `app_settings` (`alert_emails_vehiculos`, `alert_emails_seguridad`, `alert_emails_material`; sin migración). `FindingAlert::send()` usa `defer()`: sale después de responder y una falla solo queda en `laravel.log`. Se llama desde `MovementController` (salida, regreso con `newIssues()`, entrada sin salida previa) y `SafetyInspectionController`. El de material usa `movements.material_without_pass` (migración 124, se publica antes que el código): qué salió sin pase; `null` = nada. Traspasos: `WarehouseTransferController::store` avisa con `transferKind($destino)`; `FindingAlert::kinds()` agrega un tipo por centro de costos activo (`alert_emails_traspaso_{id}`). Para otro aviso, agrega su tipo en `FindingAlert::KINDS`. |
| Entradas sin salida previa | `MovementController::arrivalForm/storeArrival/leaveArrival`, `VehicleArrival` | `vehicle_arrivals` (migración 123, se publica antes que el código), `kind` = `visita` o `propia`. Van aparte de `movements` para no alterar las gráficas y reportes de salidas. Fotos en `vehicle_arrival_photos` (migración 125, se publica antes que el código; la 126 copia las anteriores y va junto con el código); sin pantalla de edición. `left_at` solo aplica a visitas; `VehicleArrival::inside()` = visitas dentro. Las propias crean una `MeterReading` (salvo unidades por horas) y se rechazan si la unidad tiene un movimiento abierto. |
| Reporte de turno de vigilancia | `MovementController::shiftReport`, vista `movements/shift-report` (hoja independiente para imprimir) | `GET /registroVehicular/movements/turno?fecha=&turno=dia\|noche&mios=1`. Turnos en `Movement::GUARD_SHIFTS` (06–18 y 18–06); `shiftRange()` / `currentShift()`. Incluye movimientos con salida o entrada dentro del turno (sin cancelados) y las unidades que seguían fuera al cierre. Accesible para cualquier usuario con sesión que vea Movimientos. |
| Reporte de un movimiento | `MovementController::report`, vista `movements/report` (hoja independiente para imprimir) | `GET /registroVehicular/movements/{movement}/report`, solo SuperAdmin como `movements.edit`. Datos guardados, notas, fotos de `movement_photos` (salida, pase y entrada). |
| Mantenimiento | `RepairController`, `PreventiveController` + `PreventiveSchedule`, `MaintenanceCost` | Costo de refacciones = salidas de almacén − devoluciones (`returned_cost`). |
| Tablero, QR y checklist | `MaintenanceController`, `EquipmentQrController`, `EquipmentChecklistController`; `ChecklistItem`, `EquipmentChecklist`, `EquipmentChecklistAnswer` | Migraciones 086 y 088. El QR abre `/mantenimiento/equipo/{identifier}` (pide sesión y `section:mantenimiento`). Un punto `critical` con falla pone `vehicles.availability = unavailable`. Las respuestas guardan el texto del punto, así que cambiar el catálogo no altera las anteriores. La lectura crea una `MeterReading`. `workOrder()` abre una sola orden por checklist. Fotos en `checklists/photos` (disco `local`). |
| Preventivo y gamas | `PreventiveController`, `MaintenancePlanController`, `PreventiveSchedule`; `MaintenancePlan`, `MaintenancePlanTask`, `PreventiveService`, `MeterReading` | Migración 068. La gama se liga por el texto de `vehicles.family`. El intervalo es el `step` más chico de la familia; en cada múltiplo toca la gama más grande que lo divide. Avisa al 10 % (`WARN_SHARE`) y a 50 y 20 horas (`HOUR_ALERTS`). |
| Indicadores, costos y rendimiento | `MaintenanceKpiController`, `MaintenanceCostController`, `FuelEfficiencyController`, `FluidDispenseController` | Solo cálculo, sin tablas propias (los despachos son la migración 072). Disponibilidad con horas calendario. Rendimiento contra la mediana de la familia (mínimo 3 equipos; `HIGH_SHARE` = 25 %). `MaintenanceCost::byVehicle()` también alimenta el Panel de Gerencia; separa lo que no está en pesos. |
| Componentes mayores y llantas | `ComponentController`; `Component`, `ComponentInstall` | Migraciones 087 y 089. Las llantas son componentes con `kind` = `llanta`. Las horas salen de las lecturas de cada montaje, no se guardan. Aviso al 90 % de la vida (`WARN_SHARE`). |
| Backlog, códigos de falla y mecánicos | `MaintenanceBacklogController`, `FailureCodeController`, `MechanicController` | Migraciones 049 y 083. Un código en uso se desactiva en vez de borrarse. |
| Servicios externos | `ServiceOrderController`; `ServiceOrder`, `ServiceOrderActivity`, `ServiceOrderMaterial` | Migración 067. Ver también «Servicios externos desde Compras». |
| Almacén | `WarehouseMovementController`, `WarehouseExitController`, `WarehouseValuationController` | Existencia = entradas − salidas por centro de costos (`WarehouseStock`). Costeo **PEPS** en `WarehouseCosting` (capas en `warehouse_entry_materials.remaining_quantity`, costos de salida en `warehouse_exit_costs`). `WarehouseStock::shortages` bloquea las filas del material: llamarlo **dentro** de la transacción. |
| Traspasos | `WarehouseTransferController`; `WarehouseTransfer`, `WarehouseTransferItem` | Migración 060. Enviar crea las salidas del origen; recibir crea la entrada del destino con el costo promedio de lo que salió. Cancelar borra las salidas y solo se puede en tránsito. |
| Inventario físico | `InventoryCountController`; `InventoryCount`, `InventoryCountLine` | Migración 062. Un conteo abierto por almacén. `apply()` calcula contra la existencia **del momento**, no la de apertura, y crea entradas y salidas de tipo «Ajuste de inventario». Aplicar exige control total de Almacén (`hasFullModuleAccess`). |
| Mínimos, ubicaciones y etiquetas | `WarehouseStockAlertController`, `WarehouseLocationController`, `WarehouseLabelController`; `WarehouseStockLevel`, `WarehouseLocation` | Mínimos y máximos por almacén y material (migración 062); generan una `Requisition` con `requisition_items.part_id`. Ubicaciones: migraciones 045 y 048. |
| Reportes e historial de almacén | `WarehouseReportController` (+ `WarehouseReportExcelExporter`), `WarehouseKardexController`, `WarehouseEntryReportController`, `WarehouseValuationController`, `LegacyWarehouseHistoryController` | `legacy_warehouse_movements` guarda lo importado de SISAD: solo consulta, no afecta existencias. |
| Compras | `RequisitionController`, `PurchaseOrderController` | Requisición → pedido autorizado → recepción en almacén. Modificar (`edit`/`update`, `PurchaseOrder::canBeEditedBy`): solo por autorizar o autorizado, sin `warehouseEntries` ni pagos aplicados; conserva folio y `ordered_on`; si quien modifica no tiene control total de Compras, un pedido autorizado vuelve a `awaiting_authorization`; al final `syncRequisition()` libera los materiales quitados. |
| Formato de entrada de almacén | `WarehouseEntryReportController::print`, vista `warehouse/entry-print` | `GET /almacen/entradas/{warehouseEntry}/imprimir` (`warehouse.entries.print`), sección `almacen` y centro de costos del usuario. Equivale al REA de SISAD. Tras guardar entrada o recepción el flash `printEntryId` muestra el enlace en `layouts/app`. |
| Servicios externos desde Compras | `ServiceOrderController::canComplete`, `modules.shared_sections.servicios_externos` | `index`, `show`, `print` y `complete` quedan en la sección compartida `servicios_externos` (mantenimiento o compras). Complementar exige `mantenimiento,servicios` o `compras,pedidos`; crear, editar y borrar siguen con `mantenimiento,servicios`. |
| Seguridad | `SafetyInspectionController`, `SafetyIncidentController`, `SafetyPendingController` | Fotos en `safety/photos` (disco `local`); se borran al reemplazarlas o quitar la anomalía. |
| Clínica | `MedicalExam` | `data` con cast `encrypted:array`: **depende de `APP_KEY`**. |
| Búsqueda de personal | `PersonnelController::index` | Filtros `?estado=`, `?centro=` (`cost_control_name`) y `?departamento=` (`department`); las opciones salen de los valores capturados. En el personal importado de SISAD ambos campos traen casi siempre el mismo valor. |
| Documentos de personal | `PersonnelController` (`storeDocument`, `document`, `destroyDocument`), `PersonnelDocument` | Lista fija en `PersonnelDocument::TYPES`. Archivos en `personnel/documents/{id}` (disco `local`), tabla `personnel_documents` (migración 102). N/A en `personnels.documents_not_applicable` (JSON) y `induction_date` (migración 103). Hoja imprimible `personnel.file-sheet` (`/rrhh/personal/{id}/expediente`); tallas `overall_size`, `safety_boot_size`, `rubber_boot_size` (migración 104). Tamaño máximo: `PersonnelDocument::maxKilobytes()` (10 MB o el límite de PHP). Al eliminar al colaborador se borra su carpeta. |
| Carga masiva de expedientes | `expedientes:importar {carpeta} [--aplicar]` (`ImportPersonnelFiles`) | Lee `manifiesto.json` de la carpeta (número, CURP, foto y documentos con su tipo). Solo carga a personal activo cuya CURP coincide; a los demás los lista como omitidos. Valida tipo por contenido y 10 MB, no repite lo que ya está en el expediente (mismo tipo y contenido) y no reemplaza una fotografía existente. Sin `--aplicar` solo simula. Copia los archivos: sube la carpeta **fuera** de `public_html`, revisa el espacio y bórrala al terminar. |
| Reclutamiento | `RecruitmentController`, `JobVacancyController`, `JobCandidateController`, `MedicalAppointmentController`, `RecruitmentCatalogController`; `HrUnit`, `JobVacancy`, `JobCandidate`, `MedicalAppointment`, `App\Support\Recruitment` | Rutas `recruitment.*` bajo `/rrhh/reclutamiento`, tablas de la migración 127. Módulo de permisos propio (`reclutamiento`), para que las unidades no entren a `rrhh`. **Unidad** = `hr_units.name` = `personnels.cost_control_name` (no son los almacenes de `cost_centers`; por eso no se renombra). Toda consulta pasa por `HrUnit::limit()` y toda ficha por `HrUnit::authorize()`; `HrUnit::seesAll()` decide quién ve todas. La vacante se cierra y reabre en `JobVacancy::syncCoverage()`, que dispara `JobCandidate` al guardarse o borrarse. La etapa «médicos» no se guarda: sale de la última cita de ingreso. `medical_appointments` no lleva resultados (son de Clínica). El alta en Personal recibe `?candidato=` y liga `job_candidates.personnel_id`. |
| Pre-nómina | `PayrollPresheetController`, `PayrollPresheetSettingsController`; `PayrollPresheet` (unidad y semana), `PayrollPresheetEntry` (incidencias en JSON con las llaves de `PayrollSlip::INPUTS`), `PayrollPresheetDesignee`; `App\Support\PresheetDeadline`, middleware `SendPresheetReminders` | Migraciones 130 y 131. Módulo aparte de Nóminas porque la sección `nominas` deja ver sueldos. Quién captura: `PayrollPresheetDesignee`, aparte de los usuarios de Reclutamiento; `PayrollPresheetSettingsController` da y quita el permiso. Fecha límite en `app_settings` (`presheet_deadline` y `presheet_deadline_weeks`). Los correos los dispara el middleware cada 15 minutos con el uso del sistema, sin tarea programada; `last_notice` evita repetirlos. La lista de personas y las sugerencias salen de `PayrollRunBuilder::candidates()` e `incidents()`; `applyPresheets()` las pasa a los recibos. |
| Nóminas | `PayrollRunController`, `PayrollSettingsController`; `Services/Payroll/PayrollCalculator` (cálculo puro, sin base) y `PayrollRunBuilder` (quién entra, kardex, recálculo), `MicrosipListing` (lee el listado tabular; solo columnas marcadas (P)/(R)) y `MicrosipComparison` (une por nombre, agrupa conceptos y repite el cálculo de ISR e IMSS con los datos de Microsip; no guarda nada), `BbvaPayrollFile` (TXT de BBVA, layout 108; los campos salen del SISAD, que nunca llegó a usarlo: relleno con espacios por confirmar con el banco); modelos `Payroll*` | Migraciones 128 y 129. Tarifas de ISR, cuotas IMSS y horas dobles por año en `config/nomina.php`: agregar el año al salir el Anexo 8. UMA, salario mínimo y subsidio, en `payroll_parameters` (pantalla). El recibo guarda copia de los datos del trabajador e `inputs` (incidencias y movimientos manuales); los renglones se rehacen en cada recálculo. Los recibos se guardan sin eventos para que la bitácora no registre importes. Con neto pactado (`agreed_net`), `PayrollCalculator::complement()` busca por bisección la percepción gravada que falta y la prorratea por días pagados. El reparto banco/efectivo se aplica al neto y nunca cambia la base de ISR ni de IMSS. Módulo confidencial y sin departamento: Sistemas, Gerencia y RH no entran sin permiso. |
| Reportes de RRHH | `HrReportController` | Rutas `hr-reports.*` bajo `/rrhh/reportes`, solo lectura con la sección `rrhh`. Contrato en `personnels.contract_type` / `contract_ends_on` (migración 105); tipos en `Personnel::CONTRACT_TYPES`. |
| Checador web | `AttendanceKioskController`, `AttendanceDevice` | `/checador` sin sesión, solo con la cookie `checador_dispositivo` (SameSite=Strict, sin CSRF en `/checador/registrar`). En la base solo queda el sha256 de la clave del dispositivo y del enlace de activación (un solo uso, 24 h; se activa con POST para que las vistas previas no lo gasten). Checadas sin conexión: cola en `localStorage`, se aceptan hasta 7 días atrás con la hora del dispositivo. Foto de la cámara (`getUserMedia`, requiere HTTPS) como JPEG de 480 px en `attendance/photos/AAAA-MM` (disco `local`), columna `attendance_punches.photo_path`; solo se guarda si el archivo es JPEG válido y la checada es nueva. Migraciones 100 y 101. |
| Asistencia, turnos y vacaciones | `AttendanceController`, `AttendanceCalculator`, `WorkShift`; `VacationAccrualService`, `VacationPolicyController` | Checadas en `attendance_punches` y turnos en `work_shifts` (migración 065). Los días de vacaciones se suman al cumplir años (`vacation_years_awarded` evita sumarlos dos veces) según `vacation_policies` (migración 038). |
| Recepción de checadas del reloj | `AttendanceSyncController`, `AttendancePunchIngest` | Recibe lo que manda `checador:enviar`, con el token `ATTENDANCE_SYNC_TOKEN` en los dos extremos. |
| Capacitaciones y comedor | `TrainingController`, `ComedorController` | Migraciones 066 y 017. `/comedor` funciona sin sesión; la consulta de registros pide `rrhh`. |
| Laboratorio | `LabSampleController`; `LabSample`, `LabBreak` | Migración 075. Resistencia y % de f'c se calculan con la carga de ruptura y el diámetro. |
| Producción | `ProductionController`, `ConcretePourController`; `ProductionLog`, `ProductionBudget`, `ConcretePour` | Migración 076. |
| Desarrollo | `MineAdvanceController`, `TopographyEstimateController`; `MineAdvance`, `MineAdvanceExplosive`, `TopographyEstimate` | Migraciones 077 y 080. Las estimaciones de topografía son solo consulta. |
| Panel de Gerencia | `ManagementDashboardController` | Solo lectura; suma directamente de las tablas de cada área. |
| Kardex de RRHH y selector de personal | `CardexController::index`, `partials/searchable-select-scripts` | La lista solo trae `personnels.active` (más el `personnel_id` pedido, aunque sea baja). El selector buscable filtra por todas las palabras sin acentos y pinta máximo 60 opciones; la primera opción del `select` se toma como marcador y no se lista. |
| Ayuda por pantalla (botón ?) | `partials/help.blade.php`, `config/ayuda.php` | El layout la incluye para usuarios con sesión. La guía se elige por nombre de ruta: la clave admite varias rutas separadas por `\|` y comodines `*`; gana la primera que coincide (las específicas van antes que las generales) y si ninguna coincide se muestra `general`. `HelpGuideFeatureTest` falla si una clave no coincide con ninguna ruta. **Al cambiar una pantalla, actualiza su guía.** |
| Buscador de piezas en requisiciones | `RequisitionController::searchParts`, vista `requisitions/create` | Migración 112: `parts.brand`, `parts.part_number` (índice) y `parts.compatible_models`, editables en la ficha del material. `GET /requisitar/piezas?q=` (`requisitions.parts`, cualquier usuario con sesión) devuelve JSON con hasta 15 materiales activos; cada palabra (mín. 2 letras, máx. 6) debe coincidir en nombre, clave, `legacy_code`, código de barras, marca, número de parte, modelos, aplicación, características o `part_equivalences.code`. La búsqueda vive en el scope `Part::matching()`, que también usa el kárdex (`WarehouseKardexController`; con un solo resultado abre su kárdex). Incluye existencia total (entradas − salidas de todos los almacenes) y la última entrada con su proveedor. Los botones de internet solo arman enlaces (Google, Mercado Libre, Amazon); no hay API externa ni claves. |
| Registro de Sistemas | `ItServiceController`, `DetectorFailureController`, `SystemsWorkbookImport`, `ModulePanelController::sistemas` | Migración 114: `it_services`, `detector_failures` (y las de Proyectos). Rutas bajo `/sistemas/`. El folio REG es el `id`. Reincidencia: `DetectorFailure::scopeRecurrent()` (se calcula, no se guarda). Los filtros propios del panel van en el cuarto parámetro de `render()`. La carga del .xlsx requiere la extensión `zip` de PHP y solo se permite sin detectores ni servicios de Sistemas (los tickets no cuentan) (crea además el proyecto *Documentación de procesos* si no existe); su prueba se omite si falta la extensión. |
| Tickets de soporte | `TicketController`, `ItService`, vistas `tickets/*` | Migración 118. Un ticket es un `it_services` con `requester_id`; Sistemas lo atiende en `ItServiceController`. Rutas `tickets.*` bajo `/soporte`, para cualquier usuario con sesión; el controlador limita cada ticket a su solicitante (el adjunto, también a Sistemas). `it_unread` y `requester_unread` alimentan los contadores del menú (`badge` en `Navigation`), que quedan en 0 si la migración aún no corre. Adjuntos en `tickets/` del disco `local`. Si `it_services` está vacía al migrar, el siguiente folio es REG-1001, para dejar libres los del Excel. |
| Avances de reportes de Sistemas | `SystemsProgressController`, `SystemsProgressNote`, `HasProgressNotes` | Tabla `systems_progress_notes` (migración 115), con una llave por tipo de reporte y borrado en cascada. Completar pone el estado `COMPLETED` del modelo y la fecha de cierre; un reporte en un estado de `CLOSED` no acepta avances. |
| Proyectos | `ProjectController`, `ProjectAuthorizationController`, `Project`, `ProjectItem`, `ProjectAuthorization`, `AuthorizationForm` | Tablas `projects` y `project_items` (migración 114). Módulo de permisos `proyectos` (`ver`, `capturar`), departamento Sistemas y a quien se le conceda. Avance = suma de `done` ÷ suma de `total` (`Project::progress()`). **Autorización:** tabla `project_authorizations` (migración 119); `AuthorizationForm` lee el .docx por sus etiquetas (requiere la extensión `zip` de PHP) y se detiene en la sección *Resolución*. Firma pública por token (`/proyecto/autorizar/{token}`); al firmar se guarda una copia HTML fija en `storage/app/private/projects/signed`. Justificación opcional en `justification_path` (migración 120), adjunta al correo; los límites (512 KB el formato y 1.5 MB la justificación) salen del máximo de 4 MB por mensaje de Microsoft Graph. Los estados *Por autorizar* y *No autorizado* no se cambian a mano (`Project::editableStatuses()`). |
| Compromisos y minutas | `CommitmentController`, `CommitmentWorkbook`, `Commitment`, `CommitmentNote`, `CommitmentMinute`, `ModulePanelController::compromisos` | Migración 116. Permiso `compromisos` (`ver`, `capturar`, `administrar`) para todas las áreas; sin él, el administrador ve las de su departamento (`Commitment::DEPARTMENTS`) y cualquiera las que tiene asignadas (`scopeVisibleTo`, `hasAccess`). Por eso `/compromisos` y su panel no llevan `section:`. Carga: `read()` (hojas *Compromisos* y *Actualización…*), `compare()` (vista previa) y `apply()` (upsert por `code`). `sheet_status` guarda el semáforo de la última carga: si `status` difiere, lo cambió el sistema y se conserva. Descarga: `export()` modifica en una copia solo la columna del semáforo y *Notas de esta semana*, con la marca `(S<id>)`; al volver en el Excel, la nota queda `in_sheet`. El último Excel está en `commitments/concentrado.xlsx` (disco `local`). La carga masiva usa el query builder para no copiar los textos a la bitácora. |
| Permisos de trabajo | `WorkPermitController`, `WorkPermit` | Migración 117. Listas de verificación en `WorkPermit::CHECKLIST`; cada permiso guarda el texto que se contestó, así que cambiar la lista no altera los anteriores. `blockers()` decide si se puede autorizar. Permisos `seguridad`: `permisos`, `autorizar_permisos`. |
| Cotizaciones | `QuotationController`, `Quotation`, `QuotationItem` | Una por requisición y proveedor. Se comparan en pesos (`priceInPesos`). `purchase_orders.quotation_id` enlaza el pedido; `purchase-orders.create` acepta `cotizacion` y `materiales`. La última compra se busca por `part_id` o por el nombre exacto del catálogo. |
| Consultas y medicamentos | `MedicalConsultationController`, `MedicineController`, `MedicalConsultation`, `Medicine`, `MedicineBatch`, `MedicineMovement` | `medical_consultations.data` va cifrado: **depende de `APP_KEY`**. `Medicine::dispense()` surte por caducidad con bloqueo de lotes; toda existencia cambia con `MedicineBatch::move()`. Permiso `clinica`: `medicamentos`. |
| Lectura de Excel | `App\Support\XlsxFile` | Lee y modifica .xlsx sin librerías; requiere la extensión `zip` de PHP. Ignora el prefijo de los elementos (ChatGPT escribe `x:`). Lo usan `CommitmentWorkbook` y `SystemsWorkbookImport`. |
| Asistente de ayuda (IA) | `AssistantController`, `HelpAssistant`, `AssistantQuestion`, `partials/help.blade.php` | Migración 113: `assistant_questions`. `POST /asistente` (`assistant.ask`, 6 por minuto y `AssistantQuestion::DAILY_LIMIT` por día y usuario). Envía a la API Interactions de Gemini, nivel gratuito (cliente HTTP de Laravel, `store: false`, modelo `gemini-3.5-flash-lite`) las reglas, `manuales/manual-usuario.md` completo, las guías de `config/ayuda.php`, el título de la pantalla y la pregunta; ningún dato de la base. **Lo que se escriba en el manual de usuario lo puede contestar el asistente a cualquier usuario.** Cada pregunta es independiente. Encendido en `app_settings.assistant_enabled` (arranca apagado; sin clave no se puede encender), pantalla `assistant-settings.*` en `/configuracion/asistente` (`role:superadmin`). Si la API falla, el usuario ve un aviso y el detalle queda en `storage/logs`. |
| Tutoriales | `TutorialController`, `App\Support\Tutorials`, `config/tutoriales.php` | Sin tabla: el catálogo (título, permiso `[módulo, acción]` y pantallas donde lo ofrece el botón ?) está en `config/tutoriales.php` y la clave es el nombre del archivo. Las pantallas que no dependen de un permiso de módulo usan `solo` (`chat`, `equipo`, `compromisos`, `sistemas`, `superadmin`), con las mismas condiciones del menú. Los MP4 **no van en el repositorio**: el superadministrador los sube en `/tutoriales` (uno por petición, hasta 10 MB o el límite de PHP) y quedan en `storage/app/private/tutoriales`, dentro del respaldo de archivos. `tutorials.video` revisa el permiso, atiende peticiones por partes (Range) y no se anota en la bitácora. Un video nuevo se agrega primero al catálogo, se publica y después se sube. |
| Chat interno | `ChatController`, `ChatSettingsController`, middleware `chat` (`ChatAccessMiddleware`), `AppSetting`, `ChatConversation` / `ChatMessage` | Migración 111: `app_settings` (clave → valor, en caché 5 min), `users.chat_enabled`, `chat_conversations`, `chat_participants` (`last_read_message_id` para no leídos) y `chat_messages`. Encendido global en `app_settings.chat_enabled` (arranca apagado), por persona en `users.chat_enabled`; `User::canUseChat()`. Rutas `chat.*` bajo `/chat` y `chat-settings.*` bajo `/configuracion/chat` (`role:superadmin`). Ventana flotante en `chat/floating.blade.php` (la incluye el layout si `canUseChat()`; no se pinta en las rutas `chat.*`; también contiene los estilos de cada mensaje). Sin websockets: la conversación abierta consulta `chat.poll` cada 4 s (con `despues=0` devuelve los últimos 60), la lista `chat.conversations` (JSON; `?personas=1` agrega las personas disponibles) cada 15 s y, con la ventana cerrada, `chat.unread` cada 30 s. Las tres rutas están en `AuditRequest::QUIET_ROUTES` y no llenan la bitácora. Estado abierto y conversación en `localStorage` (`chatf-open`, `chatf-conv`). Adjuntos (jpg/png/webp/pdf, 10 MB) en `chat/{conversación}` del disco `local`, servidos por `chat.attachment` solo a participantes. |
| Usuarios en lote | `UserController::bulk`, ruta `PATCH /configuracion/usuarios-seleccionados` (`users.bulk`, `role:superadmin`) | `bulk_action`: `permisos` (reemplaza, o une con `keep_current`; pasa por `sanitizeModuleActions`), `activar`, `desactivar`, `eliminar`. Nunca modifica la cuenta propia en las tres últimas. `eliminar` solo borra si `capturedRecords()` es 0: cuenta filas en todas las llaves foráneas a `users` que no son `cascade` (las `set null` borrarían la autoría). Todo queda en la bitácora. La lista acepta `por_pagina` 20/50/100. |
| Registro por invitación | `UserInvitationController`, `RegistrationController`; `UserInvitation`, `UserInvitationMail` | Migración 132. Público: `/registro/{token}` (`registration.*`), con un enlace por persona, de un solo uso y 15 días (`VALID_DAYS`). Superadmin: `/configuracion/invitaciones` (`user-invitations.*`). Estados: `invitada` → `pendiente` → `aceptada` o `rechazada`. La solicitud vive en `user_invitations`; el registro en `users` se crea al aceptar y la contraseña (hash) se borra de la invitación al resolver. Los envíos son síncronos, 20 por petición (`BATCH`) por el límite de Microsoft 365; `sent_at` nulo = por enviar. Aviso global en `users/invitations-notice.blade.php` y contador del menú con `UserInvitation::pendingCount()`. |
| Sistemas y Configuración | `UserController`, `EquipmentCustodyController` | Resguardo con firma pública por token (`/resguardo/firmar/{token}`). |
| Directorio | `DirectoryController`, `MicrosoftDirectory` | Lee las cuentas de Microsoft 365 con `MS_GRAPH_*` y guarda una copia por una hora. Sin configurar, la pantalla lo avisa. |
| Tailscale | `TailscaleController`, `TailscaleNetwork` | Solo lectura, con clave de API o cliente OAuth (`TAILSCALE_*`). |
| Starlink | `StarlinkMonitorController`, `StarlinkReportController`; `StarlinkTerminal`, `StarlinkReading` | Migración 082. El agente (`tools/starlink`) manda el estado a `POST /starlink/reporte` con su clave; en la base solo queda el sha256. Historial de 30 días; «Sin reporte» a los 15 minutos (`STALE_MINUTES`). |
| Consumibles de impresión | `ItConsumableController`; `ItConsumable`, `ItConsumableMovement` | Migración 073. La existencia se guarda en `it_consumables.stock` y cambia con bloqueo del registro. |
| Cargas masivas | `BulkImportController` | CSV de hasta 5 MB con plantilla descargable: personal, bajas de personal, vehículos y refacciones. Personal acepta además el .xls de SISAD. |
| Bitácora | `SystemAudit`, `AuditRequest`, `AuditLogController` | Migración 051. Registra altas, cambios y bajas de los modelos con el antes y el después, y los accesos. Para que un proceso no deje datos sensibles, guarda sin eventos (como Nóminas) o usa el query builder. |
| Eliminar registros | `RecordAdministrationController` | Solo superadmin (`canDeleteAnyRecord`). Borra directo de la tabla: respeta llaves foráneas, no dispara eventos del modelo ni borra archivos. Oculta columnas de contraseñas y claves, y rechaza el borrado si el registro cambió desde que se mostró. |
| Datos bancarios de proveedores | `SupplierController::validated`, `Supplier::BANKS` / `Supplier::validClabe()` | `suppliers.bank`, `account_number`, `clabe` (migración 107). Con `Supplier::BBVA` se guarda solo la cuenta (10 dígitos); con otro banco solo la CLABE (18 dígitos con dígito verificador). El campo que no aplica se excluye de la validación y queda en null. |
| Carga masiva de bancos de proveedores | `Supplier::importBanks()`; comando `proveedores:importar-bancos {archivo} [--aplicar]` y `POST /compras/proveedores/importar-bancos` (`module:compras,proveedores`) | JSON `[{rfc, bank, account_number, clabe}]`. Busca por RFC; solo llena proveedores sin banco y revisa cuenta BBVA de 10 dígitos o CLABE con dígito verificador. Sin `--aplicar` es simulación. El JSON trae datos bancarios: se borra del servidor al terminar. |
| Evaluación de proveedores | `SupplierController::evaluations` / `storeEvaluation` / `importEvaluations`, `SupplierEvaluation::CRITERIA` e `importSisad()`; comando `sisad:exportar-evaluaciones [--output=]` | `supplier_evaluations` (migración 110). Criterios de SISAD (`bd_compras.evaluacion`): entrega 6/4/2, producto/servicio 6/4/2, certificado 6/0; `total_points` es la suma (máx. 18). Ver: `module:compras`; registrar y cargar: `module:compras,proveedores`. La carga web (`POST /compras/proveedores/importar-evaluaciones`) recibe `{evaluations: [...]}`, liga por RFC, lee el periodo `dd/mm/aaaa - dd/mm/aaaa` y no duplica (proveedor, fecha, periodo y puntos). |
| Pagos a proveedores | `SupplierPaymentController`; `SupplierPayment`, `SupplierPaymentAllocation` | Migración 058. Un pago se reparte entre varios pedidos del mismo proveedor y moneda. `paid_amount` y `payment_status` se guardan en el pedido y se recalculan al registrar o cancelar un pago. `compras:marcar-pagados-sisad` cierra el saldo de los pedidos anteriores. |
| Caja chica de efectivo | `PettyCashController::index/storeIncome/storeExpense`, `PettyCashEntry::balance()` | `petty_cash_entries` (migración 108), `type` ingreso/salida. La salida exige centro de costos y quién recibe; pedido y equipo opcionales; `invoice_number` vacío = sin factura. Valida que no exceda el saldo. Los fondos anteriores (`petty_cash_funds`/`movements`) quedan en `/compras/caja-chica/fondos`. |
| Paneles por módulo | `ModulePanelController` | Rutas `panels.{modulo}` (`/panel/{modulo}`, middleware `section:{modulo}`), lista en `ModulePanelController::MODULES`; cada método arma secciones de mosaicos y gráficas (Chart.js por CDN, `chart()`/`monthly()`/`top()`) y usa la vista `panels.show`; periodo por `?periodo=` (`ModulePanelController::PERIODS`; `rango` con `desde`/`hasta`, máximo 366 días, si no es válido cae al mes en curso). Los textos "del mes" / "por mes" se cambian a "del periodo" / "por semana" en `render()`; con periodo menor a 14 días `monthly()` agrupa 8 semanas, si no 6 meses, terminando en el periodo. El PDF es la impresión del navegador (`@media print` en la vista) con solo las fichas marcadas: no usa librería de PDF; accesos directos en `ModulePanelController::SHORTCUTS`, filtrados con `canPerform(módulo, acción)`. `home` (`/inicio`) redirige al panel del primer módulo de `User::homeModules()` o a `public.dashboard` (panel de Registro vehicular). Login, cambio de contraseña y vista de usuario redirigen a `home`. Un apartado de un solo panel se pasa en `$extra` de `render()` y la vista lo pinta si existe (RH: `hires`, últimos 10 por `hire_date`). |
| EPP y equipo asignado | `Personnel::warehouseExits()`, `Personnel::activeCustodies()` | `personnel_id` en `warehouse_material_exits` y `equipment_custodies` (migración 106), pantalla `warehouse.epp.create` (`/almacen/epp/nueva`), que guarda con `warehouse.exits.store` llenando solicitante, departamento y destino del trabajador; también se elige en el resguardo. Resguardos anteriores se ligan por `employee_number`. EPP = categoría de material que empieza con "Equipo de Seguridad" (`Part::isSafetyEquipment()`). |

**Archivos privados:** fotos, firmas y documentos van al disco `local` (`storage/app/private`) y se sirven por una ruta con permisos, nunca por URL directa.

### Migraciones por módulo

El número es el prefijo del archivo en `database/migrations`. Al agregar una, súmala a su renglón.

| Módulo | Migraciones |
|---|---|
| Base, usuarios y permisos | 001, 002, 006, 007, 009–012, 039, 053, 054, 132 |
| Registro vehicular y vehículos | 003–005, 013, 028–031, 040, 047, 050, 090–093, 109, 121–126 |
| Personal y asistencia | 014–017, 032, 036–038, 064–066, 100–106 |
| Requisiciones y centros de costos | 033–035, 043, 055 |
| Almacén | 008, 018–026, 044–046, 048, 052, 057, 059–063, 084, 095–097, 112 |
| Compras | 056, 058, 107, 108, 110, 117 (cotizaciones) |
| Mantenimiento | 008, 049, 067, 068, 070–072, 083, 085–089 |
| Clínica | 069, 078, 079, 117 (consultas y medicamentos) |
| Seguridad | 074, 098, 099, 117 (permisos de trabajo) |
| Laboratorio, Producción y Desarrollo | 075, 076, 077, 080 |
| Sistemas, resguardos y proyectos | 041, 042, 073, 082, 094, 114, 115, 118–120 |
| Bitácora, chat, asistente y compromisos | 051, 111, 113, 116 |
| Reclutamiento, nóminas y pre-nómina | 127, 128–129, 130–131 |
| Ajustes generales | 081 (pasa las fechas y horas del sistema a la hora de México), 027 (puntajes del juego de Almacén) |
## 5. Variables de entorno

Viven solo en el `.env` de cada servidor (nunca en el repositorio ni en este manual).

| Variable | Uso |
|---|---|
| `APP_KEY` | Cifra sesiones y **los exámenes médicos**. Ver §9 antes de cambiarla. |
| `APP_PREVIOUS_KEYS` | Claves anteriores, separadas por coma, para seguir leyendo lo cifrado con ellas. |
| `APP_ENV`, `APP_DEBUG` | En producción, `production` y `false`. Con `APP_DEBUG=true` los errores muestran datos internos. |
| `APP_TIMEZONE` | Zona horaria de la aplicación. |
| `SESSION_DRIVER`, `SESSION_LIFETIME` | Dónde se guardan las sesiones y minutos sin uso antes de cerrarlas (120 si no se define). |
| `CACHE_STORE`, `QUEUE_CONNECTION`, `FILESYSTEM_DISK`, `LOG_*` | Valores estándar de Laravel; ver `.env.example`. |
| `APP_URL` | Debe ser `https://clfmarca.com`: lo usan los enlaces de los correos. |
| `DB_*` | Base de datos principal. |
| `SISAD_DB_*` | Conexión de solo lectura a SISAD (solo en la red interna). |
| `MAIL_MAILER=graph`, `MAIL_FROM_*`, `MS_GRAPH_TENANT_ID`, `MS_GRAPH_CLIENT_ID`, `MS_GRAPH_CLIENT_SECRET` | Envío de correo por Microsoft 365 (permiso de aplicación Mail.Send) y directorio. |
| `SAFETY_NOTICE_TO` | Correos, separados por coma, del aviso semanal de Seguridad. Vacío = no se envía. |
| `ATTENDANCE_SYNC_URL`, `ATTENDANCE_SYNC_TOKEN` | Envío de checadas del reloj desde la red interna. |
| `GEMINI_API_KEY` | Clave de la API de Gemini (aistudio.google.com) para el asistente de ayuda. Vacía = asistente apagado. Usar un proyecto **sin facturación** para que siga gratis: si se agota la cuota diaria, el asistente avisa "no disponible" hasta el día siguiente. En el nivel gratuito Google puede usar lo enviado para mejorar sus productos. |
| `GEMINI_MODEL` | Opcional; por omisión `gemini-3.5-flash-lite`. |
| `TAILSCALE_API_KEY`, o `TAILSCALE_OAUTH_CLIENT_ID` y `TAILSCALE_OAUTH_CLIENT_SECRET`; `TAILSCALE_TAILNET` | Consulta de dispositivos Tailscale. |
| `COMPRAS_EMPRESA`, `COMPRAS_RFC`, `COMPRAS_DOMICILIO`, `COMPRAS_TELEFONO`, `COMPRAS_CORREO`, `COMPRAS_LOGO`, `COMPRAS_PIE_PEDIDO`, `COMPRAS_IVA` | Datos fiscales y de contacto impresos en los pedidos, e IVA por omisión. |

Después de editar el `.env` en el servidor: `php artisan config:clear`.

## 6. Desarrollo y pruebas

1. Trabaja en la rama **`desarrollo`**; `main` es producción.
2. Corre las pruebas: `php artisan test` (usa SQLite en memoria; activa la extensión `zip`). Si las divides en grupos simultáneos, alguna prueba de archivos puede fallar porque comparten la carpeta simulada: repítela sola antes de buscar un error.
3. Convenciones que ya causaron errores:
   - Las pruebas usan SQLite pero producción es MariaDB: evita alias con palabras reservadas y la concatenación `||`.
   - Producción tiene `APP_LOCALE=en`: no uses `translatedFormat`; escribe los textos en español directamente.
   - En una misma vista Blade no mezcles `@php(...)` en línea con bloques `@php ... @endphp`.
   - Archivos de `public/` en vistas: `@publicAsset('images/x.png')` (Hostinger publica la raíz del proyecto).
   - Al editar con scripts, respeta los finales de línea CRLF de los archivos que los tengan.
4. La base local de `.env` puede apuntar a una copia vieja: no migres contra ella.

## 7. Despliegue

- **Cada push a `main` se publica solo:** Hostinger despliega desde GitHub.
- **Nombre del repositorio:** GitHub redirige el nombre anterior, `RegistroVehicular`. No crees otro repositorio con ese nombre: se perdería la redirección. En una copia que aún lo use: `git remote set-url origin https://github.com/Manuel-hdz/sistema-integral-marca.git`. La carpeta local puede conservar su nombre; si la cambias, corrige la ruta en la tarea programada que corre `checador:enviar`.
- `.github/workflows/migrar-produccion.yml` espera a que Hostinger tenga el commit, **respalda la base** (`app:backup-database`, carpeta `~/respaldos-bd`) y corre `migrate --force`. Si el respaldo falla, no migra.
- Antes de migrar, el flujo comprueba que las dependencias instaladas en el servidor (`vendor`) coincidan con `composer.lock`. Si falla con "Dependencias sin actualizar", entra por SSH a la carpeta del sitio, corre `composer install --no-dev` y relanza el flujo.
- **Actualizar Laravel** (al menos una vez al mes): en `desarrollo`, `composer audit` para ver avisos, `composer update laravel/framework --with-dependencies`, suite completa y revisión en navegador. Subir siempre `composer.lock`.
- Secretos del flujo (en GitHub → Settings → Secrets): `HOSTINGER_SSH_KEY`, `HOSTINGER_KNOWN_HOSTS`, `HOSTINGER_HOST`, `HOSTINGER_PORT`, `HOSTINGER_USER`, `HOSTINGER_APP_PATH`.
- Si falla con "Connection timed out", vuelve a lanzarlo: `gh run rerun <id>`. El código pudo quedar publicado sin su migración.
- **Aviso sonoro:** después del push a `main`, `powershell -ExecutionPolicy Bypass -File scripts/avisar-despliegue.ps1` espera a que termine el flujo y suena en esa PC: notificación si salió bien, alerta de error si falló. Requiere `gh` con sesión iniciada.
- Flujo recomendado: commit en `desarrollo` → `php artisan test` → merge a `main` → push → revisar el flujo de Actions.
- **Cambio con migración:** el código llega a producción minutos antes que la migración. Si una pantalla que ya existe depende de la tabla o columna nueva, publica primero **solo la migración**, espera a que el flujo termine bien y después publica el código.
- **Antes de comparar ramas:** `git fetch origin '+refs/heads/*:refs/remotes/origin/*'`. Un clon que solo sigue a `main` no actualiza `origin/desarrollo` con un `git fetch` normal.

### Cachés de rendimiento (opcional)

`php artisan config:cache && php artisan route:cache && php artisan view:cache` aceleran cada petición. **Hoy el despliegue no los corre:** si se activan a mano, hay que repetirlos **después de cada despliegue y de cada cambio del `.env`**; si no, el sitio sigue con la configuración y las rutas anteriores (las pantallas nuevas dan 404). Para quitarlos: `php artisan optimize:clear`.

### Tareas programadas

| Tarea | Cuándo | Dónde |
|---|---|---|
| Aviso de pendientes de Seguridad (`seguridad:avisar-vencidos`) | Lunes 8:07 (14:07 UTC) | `.github/workflows/aviso-seguridad.yml` (por SSH). GitHub puede lanzarlo con horas de retraso; se corre a mano desde Actions. |
| Avisos de pre-nómina | Cada 15 min, si alguien usa el sistema | Middleware `SendPresheetReminders`, dentro de la aplicación. No necesita programador. |
| Reporte de antenas Starlink | Cada 5 min | Programador de tareas de una PC en cada sitio (`tools/starlink/LEEME.md`). |
| Envío de checadas (`checador:enviar`) | Cada 15 min | Programador de tareas de una PC de la red interna. Lee lo que registra el checador anterior (`checadorclf`, que valida contra el personal de SISAD); se retira cuando todos los puntos usen el checador web. |

## 8. Comandos artisan propios

| Comando | Para qué |
|---|---|
| `app:backup-database [--dir=] [--keep=15]` | Respaldo comprimido de la base y limpieza de los viejos. |
| `app:backup-files [--dir=]` | Copia los archivos privados nuevos o cambiados. |
| `app:temporary-password [--dry-run]` | Contraseña temporal a cuentas no activadas. |
| `almacen:recalcular-costos [--almacen=CLAVE] [--aplicar]` | Recalcula el costo PEPS de las salidas. |
| `compras:marcar-pagados-sisad --hasta=AAAA-MM-DD [--aplicar]` | Marca como pagados los pedidos de SISAD hasta esa fecha. |
| `proveedores:importar-bancos {archivo} [--aplicar]` | Datos bancarios de proveedores (§4). |
| `conductores:alta-temporal [--sin=CENTRO] [--aplicar]` | Conductores provisionales sin licencia capturada (§4). |
| `expedientes:importar {carpeta} [--aplicar]` | Documentos y fotografía del personal activo (§4). |
| `seguridad:avisar-vencidos` | Aviso por correo de pendientes vencidos. |
| `checador:enviar [--desde=AAAA-MM-DD]` | Manda checadas del reloj a producción (corre en la red interna). |
| `sisad:exportar-*` / `sisad:importar-*` | Migración de cada módulo de SISAD: exportar en la red interna a JSON, importar en producción. Las importaciones se pueden repetir; sin `--aplicar` solo simulan. **Borra el JSON después** si trae datos personales o médicos. |

**Módulos de SISAD.** Cada uno tiene su par `sisad:exportar-X [--output=]` y `sisad:importar-X {archivo}`:

| X | Qué trae |
|---|---|
| `usuarios` | Cuentas, sin contraseñas y con cambio obligatorio. |
| `personal` | Expediente, fotos (`--fotos=activos`, `todos` o `ninguno`), beneficiarios e historial. |
| `clinica` | Historiales clínicos. Va después de `personal`. |
| `almacen` | Catálogo, saldo inicial e historial. Exportar: `--desde=`. Importar: `--almacen=`, `--corte=`, `--sin-saldo`. |
| `compras`, `requisiciones` | Proveedores y pedidos; requisiciones abiertas e historial reciente (`--anios=` al exportar). |
| `caja-chica` | Fondos y movimientos anteriores. |
| `mantenimiento`, `bitacora-mtto`, `combustible` | Equipos y servicios externos; historial de mantenimiento; despachos. |
| `seguridad`, `laboratorio`, `produccion`, `desarrollo`, `topografia` | Registros de cada área. |
| `consumibles` | Consumibles de impresión. |

`sisad:exportar-evaluaciones` no tiene comando de importación: su archivo se carga en *Compras › Proveedores*. El orden de la carga final está en `manuales/migracion-2027/sistemas.md`.

## 9. Seguridad del sitio

- Hostinger publica **la raíz del proyecto**. El `.htaccess` de la raíz (y el de `Equipos/`) bloquea con 403 las carpetas internas (`app`, `config`, `database`, `storage`, `vendor`, `manuales`, `.github`…), archivos `.md`, `.json`, `.lock`, `.zip`, `.log`, `.sql`, `artisan` y `.env*`. **Una carpeta o tipo de archivo nuevo en la raíz debe revisarse contra esas reglas.**
- Comprobación rápida después de un cambio de despliegue (debe dar 403):
  `curl -s -o /dev/null -w "%{http_code}" https://clfmarca.com/storage/logs/laravel.log`
- Nunca subas al repositorio `.env`, respaldos, zips del proyecto ni exportaciones de SISAD.
- **Cambio de `APP_KEY`** (si se expuso): genera la nueva con `php artisan key:generate --show`, pon la anterior en `APP_PREVIOUS_KEYS` y la nueva en `APP_KEY`, y corre `config:clear`. Así se siguen leyendo los exámenes médicos cifrados con la anterior. Todas las sesiones se cierran.
- Bitácora del sistema: **Configuración › Bitácora del sistema** (`SystemAudit`). Guarda cada acceso rechazado con usuario, IP y hora.
- **Cabeceras de seguridad** (`SecurityHeaders`, en todas las respuestas de Laravel): HSTS, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy (cámara solo para el propio sitio: checador y QR) y CSP. **Si una pantalla carga algo de otro dominio, agrégalo a `SecurityHeaders::CSP`** o el navegador lo bloqueará. HSTS incluye subdominios: cualquiera que se use debe tener HTTPS.
- **Versión de PHP:** no se anuncia (`X-Powered-By` se quita en `SecurityHeaders`). La rama 8.3 recibe parches de seguridad hasta el 31 de diciembre de 2027; planear antes el cambio a 8.4 o 8.5 en hPanel › Avanzado › Configuración de PHP, probando primero la suite completa con esa versión.
- **Sesión única y "Recordarme"** (`SingleSession`, `AuthController`): cada acceso guarda `current_session_id` y cambia `remember_token`. Si la sesión caducó pero la cookie "Recordarme" sigue vigente (30 días, `config/auth.php`), se adopta la sesión nueva. Cambiar la contraseña también cambia el token; un usuario inactivo no puede reanudar.
- **Direcciones de acceso:** `/login` y `/logout`. Las anteriores, bajo `/registroVehicular`, redirigen con 307 para conservar los datos del formulario; no las quites, hay enlaces y favoritos que las usan.
- **Límite de intentos de acceso** (`AuthController::LOGIN_LIMITS`): 5 fallos por minuto y 20 por hora para cada usuario desde una misma IP; después responde 429 y se libera solo. Entrar bien borra la cuenta.

## 10. Respaldo y recuperación

**Base de datos** (`app:backup-database`):
- El despliegue la respalda **solo cuando hay migraciones pendientes**, justo antes de migrar; si el respaldo falla, no migra.
- Archivo `~/respaldos-bd/<base>-AAAAMMDD-HHMMSS.sql.gz` (mysqldump con `--single-transaction`, comprimido). Se conservan los **15 más recientes** (`--keep`).
- Respaldo a mano en cualquier momento (por SSH, desde la carpeta del sitio): `php artisan app:backup-database --dir="$HOME/respaldos-bd"`. Hazlo antes de cargas masivas o importaciones de SISAD.

**Archivos** (`app:backup-files`):
- En **cada** despliegue copia a `~/respaldos-archivos` los archivos nuevos o cambiados de `storage/app/private` (documentos del expediente, fotos del checador, firmas, adjuntos del chat), con las mismas carpetas. Nunca borra: lo eliminado en el sistema sigue en el respaldo.
- **No respalda el disco `public`** (`storage/app/public`): fotos de materiales y facturas de entradas y salidas de almacén (`facturas-compras`, `facturas-salidas`).
- Ambos respaldos están en el mismo servidor. Baja una copia fuera (por ejemplo cada mes, con el administrador de archivos de Hostinger o `scp`) para protegerte de una falla del servidor.

**Restaurar la base** (por SSH, desde la carpeta del sitio):
1. `php artisan down` para que nadie capture mientras tanto.
2. Respalda el estado actual: `php artisan app:backup-database --dir="$HOME/respaldos-bd"`.
3. Restaura el respaldo elegido (pide la contraseña de la base; no la escribas en la línea de comando):
   `gunzip -c ~/respaldos-bd/<base>-AAAAMMDD-HHMMSS.sql.gz | mysql -h <host> -u <usuario> -p <base>`
4. `php artisan migrate:status` para revisar que coincida con el código desplegado; si el respaldo es anterior a una migración, `php artisan migrate --force`.
5. `php artisan optimize:clear` y `php artisan up`.

Todo lo capturado después del respaldo se pierde; avisa a las áreas antes.

**Restaurar archivos:** `cp -an ~/respaldos-archivos/. storage/app/private/` devuelve los que falten sin pisar los actuales (quita la `n` para reemplazarlos).

## 11. Pendientes conocidos

- Corte con SISAD: inicio de uso el 1 de enero de 2027, carga final el 31 de diciembre después del inventario anual. Pasos y orden de importación en `manuales/migracion-2027/sistemas.md`; guías por área en la misma carpeta.
- Facturas CFDI de proveedores (pendiente de revisar con Contabilidad).
- Compromisos, etapa 2: leer la transcripción de Teams (Microsoft Graph) y proponer la minuta con una IA de pago, con aprobación de una persona. El nivel gratuito de Gemini no sirve: Google puede usar esos datos.
- Respaldo del disco `public` (fotos de materiales y facturas de almacén) y copia de los respaldos fuera del servidor.

---

## Trabajo en equipo

Las reglas de ramas, migraciones y publicación están en `CLAUDE.md`, en la raíz del proyecto; Claude Code las lee al iniciar. En GitHub, `main` está protegida: requiere un pull request con una aprobación; solo el administrador del repositorio puede publicar directo.

## Cómo mantener estos manuales

Con cada cambio, en el mismo commit:
1. **Pantalla o procedimiento nuevo o distinto** → actualiza `manual-usuario.md` en la sección del módulo y su guía del botón ? en `config/ayuda.php`.
2. **Migración, variable de entorno, comando, tarea programada, regla de seguridad o despliegue** → actualiza `manual-tecnico.md`.
3. Cambia la fecha de "Última revisión" del manual que tocaste.
