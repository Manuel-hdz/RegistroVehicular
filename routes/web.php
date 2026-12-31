<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\CardexImportController;
use App\Http\Controllers\CardexController;
use App\Http\Controllers\ComedorController;
use App\Http\Controllers\CostCenterController;
use App\Http\Controllers\DepartureController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\DriverDestroyController;
use App\Http\Controllers\EquipmentCustodyController;
use App\Http\Controllers\GraphController;
use App\Http\Controllers\HumanResourcesController;
use App\Http\Controllers\MovementController;
use App\Http\Controllers\PacmanScoreController;
use App\Http\Controllers\PasswordChangeController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\PublicDashboardController;
use App\Http\Controllers\RequisitionController;
use App\Http\Controllers\TeamPermissionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VacationPolicyController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleDestroyController;
use App\Http\Controllers\WarehouseMovementController;
use App\Http\Controllers\WarehouseLocationController;
use App\Http\Controllers\WarehouseReportController;
use Illuminate\Support\Facades\Route;

Route::middleware('impersonation-preview')->group(function () {
Route::view('/', 'landing');
Route::get('/resguardo/firmar/{token}', [EquipmentCustodyController::class, 'signForm'])->middleware('throttle:30,1')->name('equipment-custodies.sign');
Route::post('/resguardo/firmar/{token}', [EquipmentCustodyController::class, 'sign'])->middleware('throttle:10,1')->name('equipment-custodies.sign.store');
Route::get('/proyecto/autorizar/{token}', [\App\Http\Controllers\ProjectAuthorizationController::class, 'signForm'])->middleware('throttle:30,1')->name('projects.authorize');
Route::post('/proyecto/autorizar/{token}', [\App\Http\Controllers\ProjectAuthorizationController::class, 'sign'])->middleware('throttle:10,1')->name('projects.authorize.store');
// Registro por invitación: el enlace llega por correo. Con su propio contador, porque toda la oficina sale con la misma IP.
Route::get('/registro/{token}', [\App\Http\Controllers\RegistrationController::class, 'form'])->middleware('throttle:120,1,registro-ver')->name('registration.form');
Route::post('/registro/{token}', [\App\Http\Controllers\RegistrationController::class, 'store'])->middleware('throttle:60,1,registro-enviar')->name('registration.store');
// Checadas que manda la PC de la red interna (php artisan checador:enviar). Se autentica con ATTENDANCE_SYNC_TOKEN.
Route::prefix('checador')->middleware('throttle:60,1')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->group(function () {
    Route::get('/ultima', [\App\Http\Controllers\AttendanceSyncController::class, 'last'])->name('attendance.sync.last');
    Route::post('/checadas', [\App\Http\Controllers\AttendanceSyncController::class, 'store'])->name('attendance.sync.store');
});
// Checador web: solo en dispositivos activados por RH (cookie del dispositivo, sin iniciar sesión).
Route::prefix('checador')->controller(\App\Http\Controllers\AttendanceKioskController::class)->group(function () {
    Route::get('/', 'kiosk')->name('attendance.kiosk');
    Route::get('/activar/{token}', 'activationForm')->middleware('throttle:30,1')->name('attendance.kiosk.activate');
    Route::post('/activar/{token}', 'activate')->middleware('throttle:10,1')->name('attendance.kiosk.activate.store');
    // Sin CSRF: la pantalla queda abierta días; la cookie del dispositivo es SameSite=Strict.
    Route::post('/registrar', 'punch')->middleware('throttle:120,1')
        ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('attendance.kiosk.punch');
});
// Estado de cada antena Starlink que manda el agente de su sitio. Cada antena se autentica con su propia clave.
Route::post('/starlink/reporte', [\App\Http\Controllers\StarlinkReportController::class, 'store'])->middleware('throttle:120,1')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])->name('starlink.report');
Route::get('/comedor', [ComedorController::class, 'index'])->name('comedor.index');
Route::get('/escaner.webmanifest', [\App\Http\Controllers\EquipmentQrController::class, 'manifest'])->name('equipment-qr.manifest');
Route::post('/comedor', [ComedorController::class, 'store'])->name('comedor.store');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::prefix('registroVehicular')->group(function () {
    Route::redirect('/', '/registroVehicular/dashboard');

    // Direcciones anteriores del acceso: 307 conserva el formulario de quien tenía la pantalla abierta.
    Route::redirect('/login', '/login', 307);
    Route::redirect('/logout', '/logout', 307);

    Route::middleware(['auth', \App\Http\Middleware\SingleSession::class])->group(function () {
        Route::get('/movements', [MovementController::class, 'index'])->name('movements.index');
        Route::get('/movements/create', [MovementController::class, 'create'])->name('movements.create');
        Route::get('/movements/entrada-directa', [MovementController::class, 'arrivalForm'])->name('vehicle-arrivals.create');
        Route::post('/movements/entrada-directa', [MovementController::class, 'storeArrival'])->name('vehicle-arrivals.store');
        Route::put('/movements/entrada-directa/{arrival}/salida', [MovementController::class, 'leaveArrival'])->name('vehicle-arrivals.leave');
        Route::get('/movements/entrada-directa/{arrival}/foto', [MovementController::class, 'arrivalPhoto'])->name('vehicle-arrivals.photo');
        Route::get('/movements/entrada-directa/{arrival}/fotos/{photo}', [MovementController::class, 'showArrivalPhoto'])->name('vehicle-arrivals.photos.show');
        Route::get('/movements/turno', [MovementController::class, 'shiftReport'])->name('movements.shift-report');
        Route::post('/movements', [MovementController::class, 'store'])->name('movements.store');
        Route::get('/movements/{movement}/checkin', [MovementController::class, 'checkinForm'])->name('movements.checkin.form');
        Route::put('/movements/{movement}/checkin', [MovementController::class, 'checkin'])->name('movements.checkin');
        Route::get('/movements/{movement}/foto/{side}', [MovementController::class, 'photo'])->whereIn('side', ['salida', 'entrada'])->name('movements.photo');
        Route::get('/movements/{movement}/fotos/{photo}', [MovementController::class, 'showPhoto'])->name('movements.photos.show');

        Route::middleware('section:conductores')->group(function () {
            Route::get('/conductores', [DriverController::class, 'index'])->name('drivers.index');
            Route::middleware('module:conductores,editar')->group(function () {
                Route::resource('conductores', DriverController::class)
                    ->parameters(['conductores' => 'driver'])
                    ->names('drivers')
                    ->only(['create', 'store', 'edit', 'update']);
            });
            Route::delete('/conductores/{driver}', DriverDestroyController::class)
                ->middleware('role:superadmin')
                ->name('drivers.destroy');
        });

        Route::middleware('module:administracion,salidas')->group(function () {
            Route::get('/departures', [DepartureController::class, 'index'])->name('departures.index');
            Route::get('/departures/export', [DepartureController::class, 'export'])->name('departures.export');
            Route::get('/departures/export-excel', [DepartureController::class, 'exportExcel'])->name('departures.export.excel');
        });

        Route::middleware('role:superadmin')->group(function () {
            Route::get('/movements/{movement}/edit', [MovementController::class, 'edit'])->name('movements.edit');
            Route::get('/movements/{movement}/report', [MovementController::class, 'report'])->name('movements.report');
            Route::put('/movements/{movement}', [MovementController::class, 'update'])->name('movements.update');
            Route::put('/movements/{movement}/cancel', [MovementController::class, 'cancel'])->name('movements.cancel');
        });
    });

    Route::middleware(['auth', \App\Http\Middleware\SingleSession::class])->group(function () {
        Route::get('/dashboard', [PublicDashboardController::class, 'index'])->name('public.dashboard');
        Route::get('/dashboard/graph/by-day.png', [GraphController::class, 'byDay'])->name('dashboard.graph.byday');
        Route::get('/dashboard/graph/top-vehicles.png', [GraphController::class, 'topVehiclesDepartures'])->name('dashboard.graph.topvehicles');
        Route::get('/dashboard/graph/top-km.png', [GraphController::class, 'topVehiclesKm'])->name('dashboard.graph.topkm');
        Route::get('/dashboard/graph/top-drivers.png', [GraphController::class, 'topDriversDepartures'])->name('dashboard.graph.topdrivers');
        Route::get('/dashboard/graph/status', [GraphController::class, 'status'])->name('dashboard.graph.status');
    });
});
});

Route::middleware(['auth', \App\Http\Middleware\SingleSession::class])->group(function () {
    Route::get('/cambiar-contrasena', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::put('/cambiar-contrasena', [PasswordChangeController::class, 'update'])->name('password.change.update');
});

Route::middleware(['auth', \App\Http\Middleware\SingleSession::class, 'impersonation-preview'])->group(function () {
    // Pantalla principal de cada módulo; /inicio lleva a la del departamento del usuario.
    Route::get('/inicio', [\App\Http\Controllers\ModulePanelController::class, 'home'])->name('home');
    foreach (array_keys(\App\Http\Controllers\ModulePanelController::MODULES) as $panel) {
        Route::get('/panel/'.$panel, [\App\Http\Controllers\ModulePanelController::class, $panel])
            ->middleware(match ($panel) {
                'sistemas' => ['section:configuracion', \App\Http\Middleware\SystemsOnly::class],
                'compromisos' => [], // cada área ve el suyo; lo valida el controlador
                default => 'section:'.$panel,
            })->name('panels.'.$panel);
    }

    // Requisiciones: cualquier usuario con sesión elabora; el admin de su departamento autoriza.
    Route::get('/requisitar', [RequisitionController::class, 'create'])->name('requisitions.create');
    Route::post('/requisitar', [RequisitionController::class, 'store'])->name('requisitions.store');
    Route::get('/requisitar/piezas', [RequisitionController::class, 'searchParts'])->name('requisitions.parts');
    Route::get('/requisiciones', [RequisitionController::class, 'index'])->name('requisitions.index');
    Route::get('/directorio', [\App\Http\Controllers\DirectoryController::class, 'index'])->name('directory.index');

    // Videotutoriales: cada quien ve los de sus permisos (config/tutoriales.php); los sube el superadministrador.
    Route::prefix('tutoriales')->controller(\App\Http\Controllers\TutorialController::class)->name('tutorials.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->middleware('role:superadmin')->name('store');
        Route::get('/{slug}/video', 'video')->name('video');
    });

    // Tickets de soporte: cualquier usuario con sesión; cada quien ve solo los suyos (lo valida el controlador).
    Route::prefix('soporte')->controller(\App\Http\Controllers\TicketController::class)->name('tickets.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::get('/{ticket}', 'show')->name('show');
        Route::post('/{ticket}/comentarios', 'comment')->name('comment');
        Route::get('/{ticket}/adjunto', 'attachment')->name('attachment');
    });

    // Asistente de ayuda con IA del botón "?" (lo enciende el superadministrador).
    Route::post('/asistente', [\App\Http\Controllers\AssistantController::class, 'ask'])->middleware('throttle:6,1')->name('assistant.ask');

    // Chat interno (lo enciende o apaga el superadministrador en Configuración → Chat interno).
    Route::prefix('chat')->middleware('chat')->group(function () {
        Route::get('/', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
        Route::get('/no-leidos', [\App\Http\Controllers\ChatController::class, 'unread'])->name('chat.unread');
        Route::get('/conversaciones', [\App\Http\Controllers\ChatController::class, 'conversations'])->name('chat.conversations');
        Route::post('/directa', [\App\Http\Controllers\ChatController::class, 'startDirect'])->name('chat.direct');
        Route::post('/grupos', [\App\Http\Controllers\ChatController::class, 'storeGroup'])->name('chat.groups.store');
        Route::get('/adjuntos/{message}', [\App\Http\Controllers\ChatController::class, 'attachment'])->name('chat.attachment');
        Route::get('/{conversation}', [\App\Http\Controllers\ChatController::class, 'index'])->name('chat.show');
        Route::get('/{conversation}/nuevos', [\App\Http\Controllers\ChatController::class, 'poll'])->name('chat.poll');
        Route::post('/{conversation}/mensajes', [\App\Http\Controllers\ChatController::class, 'send'])->name('chat.send');
        Route::post('/{conversation}/integrantes', [\App\Http\Controllers\ChatController::class, 'addMembers'])->name('chat.members');
        Route::delete('/{conversation}/salir', [\App\Http\Controllers\ChatController::class, 'leave'])->name('chat.leave');
    });
    Route::patch('/requisiciones/{requisition}/autorizar', [RequisitionController::class, 'authorizeRequisition'])->name('requisitions.authorize');
    Route::patch('/requisiciones/{requisition}/no-autorizar', [RequisitionController::class, 'reject'])->name('requisitions.reject');

    Route::get('/mi-equipo', [TeamPermissionController::class, 'index'])->name('team.index');
    Route::patch('/mi-equipo/{member}', [TeamPermissionController::class, 'update'])->name('team.update');
    Route::post('/vista-usuario', [UserController::class, 'startPreview'])->name('impersonation.start');
    Route::delete('/vista-usuario', [UserController::class, 'stopPreview'])->name('impersonation.stop');

    Route::prefix('seguridad')->middleware('section:seguridad')->group(function () {
        Route::middleware('module:seguridad,recorridos')->group(function () {
            Route::get('/recorridos/nuevo', [\App\Http\Controllers\SafetyInspectionController::class, 'create'])->name('safety.inspections.create');
            Route::post('/recorridos', [\App\Http\Controllers\SafetyInspectionController::class, 'store'])->name('safety.inspections.store');
            Route::get('/recorridos/{inspection}/editar', [\App\Http\Controllers\SafetyInspectionController::class, 'edit'])->name('safety.inspections.edit');
            Route::put('/recorridos/{inspection}', [\App\Http\Controllers\SafetyInspectionController::class, 'update'])->name('safety.inspections.update');
            Route::patch('/anomalias/{finding}/cerrar', [\App\Http\Controllers\SafetyInspectionController::class, 'closeFinding'])->name('safety.findings.close');
        });
        Route::middleware('module:seguridad,accidentes')->group(function () {
            Route::get('/accidentes/nuevo', [\App\Http\Controllers\SafetyIncidentController::class, 'create'])->name('safety.incidents.create');
            Route::post('/accidentes', [\App\Http\Controllers\SafetyIncidentController::class, 'store'])->name('safety.incidents.store');
            Route::get('/accidentes/{incident}/editar', [\App\Http\Controllers\SafetyIncidentController::class, 'edit'])->name('safety.incidents.edit');
            Route::put('/accidentes/{incident}', [\App\Http\Controllers\SafetyIncidentController::class, 'update'])->name('safety.incidents.update');
            Route::patch('/acciones/{action}/cumplida', [\App\Http\Controllers\SafetyIncidentController::class, 'completeAction'])->name('safety.actions.complete');
        });
        Route::prefix('permisos')->controller(\App\Http\Controllers\WorkPermitController::class)->name('safety.permits.')->group(function () {
            Route::middleware('module:seguridad,permisos')->group(function () {
                Route::get('/nuevo', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{permit}/editar', 'edit')->name('edit');
                Route::put('/{permit}', 'update')->name('update');
                Route::patch('/{permit}/cerrar', 'close')->name('close');
                Route::patch('/{permit}/cancelar', 'cancel')->name('cancel');
            });
            Route::patch('/{permit}/autorizar', 'authorizePermit')->middleware('module:seguridad,autorizar_permisos')->name('authorize');
            Route::get('/', 'index')->name('index');
            Route::get('/{permit}', 'show')->name('show');
            Route::get('/{permit}/imprimir', 'print')->name('print');
            Route::get('/{permit}/foto', 'photo')->name('photo');
        });
        Route::get('/anomalias/{finding}/foto/{side}', [\App\Http\Controllers\SafetyInspectionController::class, 'photo'])->whereIn('side', ['anomalia', 'correccion'])->name('safety.findings.photo');
        Route::get('/pendientes', [\App\Http\Controllers\SafetyPendingController::class, 'index'])->name('safety.pending');
        Route::get('/recorridos', [\App\Http\Controllers\SafetyInspectionController::class, 'index'])->name('safety.inspections.index');
        Route::get('/recorridos/{inspection}', [\App\Http\Controllers\SafetyInspectionController::class, 'show'])->name('safety.inspections.show');
        Route::get('/accidentes', [\App\Http\Controllers\SafetyIncidentController::class, 'index'])->name('safety.incidents.index');
        Route::get('/accidentes/{incident}', [\App\Http\Controllers\SafetyIncidentController::class, 'show'])->name('safety.incidents.show');
    });

    Route::prefix('laboratorio')->middleware('section:laboratorio')->group(function () {
        Route::middleware('module:laboratorio,capturar')->group(function () {
            Route::get('/muestras/nueva', [\App\Http\Controllers\LabSampleController::class, 'create'])->name('lab.create');
            Route::post('/muestras', [\App\Http\Controllers\LabSampleController::class, 'store'])->name('lab.store');
            Route::get('/muestras/{sample}/editar', [\App\Http\Controllers\LabSampleController::class, 'edit'])->name('lab.edit');
            Route::put('/muestras/{sample}', [\App\Http\Controllers\LabSampleController::class, 'update'])->name('lab.update');
            Route::post('/muestras/{sample}/rupturas', [\App\Http\Controllers\LabSampleController::class, 'storeBreak'])->name('lab.breaks.store');
            Route::delete('/rupturas/{break}', [\App\Http\Controllers\LabSampleController::class, 'destroyBreak'])->name('lab.breaks.destroy');
        });
        Route::get('/', [\App\Http\Controllers\LabSampleController::class, 'index'])->name('lab.index');
        Route::get('/muestras/{sample}', [\App\Http\Controllers\LabSampleController::class, 'show'])->name('lab.show');
    });

    Route::prefix('produccion')->middleware('section:produccion')->group(function () {
        Route::middleware('module:produccion,bitacora')->group(function () {
            Route::post('/', [\App\Http\Controllers\ProductionController::class, 'store'])->name('production.store');
            Route::delete('/registros/{log}', [\App\Http\Controllers\ProductionController::class, 'destroy'])->name('production.destroy');
            Route::post('/presupuestos', [\App\Http\Controllers\ProductionController::class, 'storeBudget'])->name('production.budgets.store');
        });
        Route::middleware('module:produccion,colados')->group(function () {
            Route::post('/colados', [\App\Http\Controllers\ConcretePourController::class, 'store'])->name('pours.store');
            Route::patch('/colados/{pour}/pago', [\App\Http\Controllers\ConcretePourController::class, 'togglePaid'])->name('pours.paid');
            Route::delete('/colados/{pour}', [\App\Http\Controllers\ConcretePourController::class, 'destroy'])->name('pours.destroy');
        });
        Route::get('/', [\App\Http\Controllers\ProductionController::class, 'index'])->name('production.index');
        Route::get('/colados', [\App\Http\Controllers\ConcretePourController::class, 'index'])->name('pours.index');
    });

    Route::get('/gerencia', [\App\Http\Controllers\ManagementDashboardController::class, 'index'])->middleware('section:gerencia')->name('management.index');

    Route::prefix('desarrollo')->middleware('section:desarrollo')->group(function () {
        Route::middleware('module:desarrollo,capturar')->group(function () {
            Route::get('/avance/nuevo', [\App\Http\Controllers\MineAdvanceController::class, 'create'])->name('mine.create');
            Route::post('/avance', [\App\Http\Controllers\MineAdvanceController::class, 'store'])->name('mine.store');
            Route::get('/avance/{advance}/editar', [\App\Http\Controllers\MineAdvanceController::class, 'edit'])->name('mine.edit');
            Route::put('/avance/{advance}', [\App\Http\Controllers\MineAdvanceController::class, 'update'])->name('mine.update');
        });
        Route::get('/', [\App\Http\Controllers\MineAdvanceController::class, 'index'])->name('mine.index');
        Route::get('/estimaciones-topografia', [\App\Http\Controllers\TopographyEstimateController::class, 'index'])->name('mine.estimates');
    });

    Route::prefix('clinica')->middleware('section:clinica')->group(function () {
        Route::middleware('module:clinica,capturar')->group(function () {
            Route::get('/historiales/nuevo', [\App\Http\Controllers\MedicalExamController::class, 'create'])->name('clinic.create');
            Route::post('/historiales', [\App\Http\Controllers\MedicalExamController::class, 'store'])->name('clinic.store');
            Route::get('/historiales/{exam}/editar', [\App\Http\Controllers\MedicalExamController::class, 'edit'])->name('clinic.edit');
            Route::put('/historiales/{exam}', [\App\Http\Controllers\MedicalExamController::class, 'update'])->name('clinic.update');
            Route::delete('/historiales/{exam}', [\App\Http\Controllers\MedicalExamController::class, 'destroy'])->name('clinic.destroy');
            Route::post('/medicos', [\App\Http\Controllers\ClinicDoctorController::class, 'store'])->name('clinic.doctors.store');
            Route::post('/medicos/{doctor}/designar', [\App\Http\Controllers\ClinicDoctorController::class, 'designate'])->name('clinic.doctors.designate');
            Route::post('/empresas', [\App\Http\Controllers\ClinicCompanyController::class, 'store'])->name('clinic.companies.store');
            Route::put('/empresas/{company}', [\App\Http\Controllers\ClinicCompanyController::class, 'update'])->name('clinic.companies.update');
        });
        Route::prefix('consultas')->controller(\App\Http\Controllers\MedicalConsultationController::class)->name('clinic.consultations.')->group(function () {
            Route::middleware('module:clinica,capturar')->group(function () {
                Route::get('/nueva', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{consultation}/editar', 'edit')->name('edit');
                Route::put('/{consultation}', 'update')->name('update');
            });
            Route::get('/', 'index')->name('index');
            Route::get('/{consultation}', 'show')->name('show');
        });
        Route::prefix('medicamentos')->controller(\App\Http\Controllers\MedicineController::class)->name('clinic.medicines.')->group(function () {
            Route::middleware('module:clinica,medicamentos')->group(function () {
                Route::post('/', 'store')->name('store');
                Route::put('/{medicine}', 'update')->name('update');
                Route::post('/{medicine}/entradas', 'entry')->name('entry');
                Route::patch('/lotes/{batch}', 'adjust')->name('adjust');
            });
            Route::get('/', 'index')->name('index');
            Route::get('/{medicine}', 'show')->name('show');
        });
        Route::get('/', [\App\Http\Controllers\MedicalExamController::class, 'index'])->name('clinic.index');
        Route::get('/periodicos', [\App\Http\Controllers\MedicalExamController::class, 'periodic'])->name('clinic.periodic');
        Route::get('/reportes', [\App\Http\Controllers\MedicalExamController::class, 'reports'])->name('clinic.reports');
        Route::get('/medicos', [\App\Http\Controllers\ClinicDoctorController::class, 'index'])->name('clinic.doctors.index');
        Route::get('/empresas', [\App\Http\Controllers\ClinicCompanyController::class, 'index'])->name('clinic.companies.index');
        Route::get('/historiales/{exam}', [\App\Http\Controllers\MedicalExamController::class, 'show'])->name('clinic.show');
        Route::get('/historiales/{exam}/imprimir', [\App\Http\Controllers\MedicalExamController::class, 'print'])->name('clinic.print');
    });

    Route::prefix('mantenimiento')->middleware('section:mantenimiento')->group(function () {
        Route::get('/', [\App\Http\Controllers\MaintenanceController::class, 'index'])->name('maintenance.index');
        Route::get('/backlog', [\App\Http\Controllers\MaintenanceBacklogController::class, 'index'])->name('maintenance.backlog.index');
        Route::post('/backlog', [\App\Http\Controllers\MaintenanceBacklogController::class, 'store'])->middleware('module:mantenimiento,backlog')->name('maintenance.backlog.store');
        Route::put('/backlog/{backlogItem}', [\App\Http\Controllers\MaintenanceBacklogController::class, 'update'])->middleware('module:mantenimiento,backlog')->name('maintenance.backlog.update');
        Route::put('/vehiculos/{vehicle}', [\App\Http\Controllers\MaintenanceController::class, 'update'])->middleware('module:mantenimiento,unidades')->name('maintenance.update');
        Route::get('/mecanicos', [\App\Http\Controllers\MechanicController::class, 'index'])->name('mechanics.index');
        Route::post('/mecanicos/sincronizar', [\App\Http\Controllers\MechanicController::class, 'sync'])->middleware('module:mantenimiento,mecanicos')->name('mechanics.sync');
        Route::resource('mecanicos', \App\Http\Controllers\MechanicController::class)
            ->parameters(['mecanicos' => 'mechanic'])
            ->names('mechanics')
            ->only(['create', 'store', 'edit', 'update'])
            ->middleware('module:mantenimiento,mecanicos');
        Route::middleware('module:mantenimiento,servicios')->group(function () {
            Route::get('/servicios-externos/nueva', [\App\Http\Controllers\ServiceOrderController::class, 'create'])->name('service-orders.create');
            Route::post('/servicios-externos', [\App\Http\Controllers\ServiceOrderController::class, 'store'])->name('service-orders.store');
            Route::get('/servicios-externos/{serviceOrder}/editar', [\App\Http\Controllers\ServiceOrderController::class, 'edit'])->name('service-orders.edit');
            Route::put('/servicios-externos/{serviceOrder}', [\App\Http\Controllers\ServiceOrderController::class, 'update'])->name('service-orders.update');
            Route::delete('/servicios-externos/{serviceOrder}', [\App\Http\Controllers\ServiceOrderController::class, 'destroy'])->name('service-orders.destroy');
        });
        Route::middleware('module:mantenimiento,preventivo')->group(function () {
            Route::post('/preventivo/lecturas', [\App\Http\Controllers\PreventiveController::class, 'storeReadings'])->name('preventive.readings.store');
            Route::post('/equipos/{vehicle}/lecturas', [\App\Http\Controllers\PreventiveController::class, 'storeReading'])->name('preventive.reading.store');
            Route::delete('/equipos/{vehicle}/lecturas/{reading}', [\App\Http\Controllers\PreventiveController::class, 'destroyReading'])->name('preventive.reading.destroy');
            Route::post('/equipos/{vehicle}/servicios-preventivos', [\App\Http\Controllers\PreventiveController::class, 'storeService'])->name('preventive.service.store');
            Route::delete('/equipos/{vehicle}/servicios-preventivos/{service}', [\App\Http\Controllers\PreventiveController::class, 'destroyService'])->name('preventive.service.destroy');
            Route::get('/gamas/nueva', [\App\Http\Controllers\MaintenancePlanController::class, 'create'])->name('maintenance-plans.create');
            Route::post('/gamas', [\App\Http\Controllers\MaintenancePlanController::class, 'store'])->name('maintenance-plans.store');
            Route::get('/gamas/{plan}/editar', [\App\Http\Controllers\MaintenancePlanController::class, 'edit'])->name('maintenance-plans.edit');
            Route::put('/gamas/{plan}', [\App\Http\Controllers\MaintenancePlanController::class, 'update'])->name('maintenance-plans.update');
            Route::delete('/gamas/{plan}', [\App\Http\Controllers\MaintenancePlanController::class, 'destroy'])->name('maintenance-plans.destroy');
        });
        Route::get('/preventivo', [\App\Http\Controllers\PreventiveController::class, 'index'])->name('preventive.index');
        Route::get('/equipos/{vehicle}/gama/{plan}', [\App\Http\Controllers\PreventiveController::class, 'sheet'])->name('preventive.sheet');
        Route::get('/gamas', [\App\Http\Controllers\MaintenancePlanController::class, 'index'])->name('maintenance-plans.index');
        Route::get('/componentes', [\App\Http\Controllers\ComponentController::class, 'index'])->name('components.index');
        Route::get('/llantas', [\App\Http\Controllers\ComponentController::class, 'index'])->name('tires.index');
        Route::middleware('module:mantenimiento,componentes')->group(function () {
            Route::get('/componentes/nuevo', [\App\Http\Controllers\ComponentController::class, 'create'])->name('components.create');
            Route::post('/componentes', [\App\Http\Controllers\ComponentController::class, 'store'])->name('components.store');
            Route::get('/componentes/{component}/editar', [\App\Http\Controllers\ComponentController::class, 'edit'])->name('components.edit');
            Route::put('/componentes/{component}', [\App\Http\Controllers\ComponentController::class, 'update'])->name('components.update');
            Route::post('/componentes/{component}/montar', [\App\Http\Controllers\ComponentController::class, 'install'])->name('components.install');
            Route::post('/componentes/{component}/desmontar', [\App\Http\Controllers\ComponentController::class, 'remove'])->name('components.remove');
        });
        Route::get('/componentes/{component}', [\App\Http\Controllers\ComponentController::class, 'show'])->name('components.show');
        Route::get('/checklist', [\App\Http\Controllers\EquipmentChecklistController::class, 'index'])->name('checklists.index');
        Route::get('/checklist/puntos', [\App\Http\Controllers\EquipmentChecklistController::class, 'items'])->name('checklists.items');
        Route::post('/checklist/puntos', [\App\Http\Controllers\EquipmentChecklistController::class, 'storeItem'])->middleware('module:mantenimiento,preventivo')->name('checklists.items.store');
        Route::patch('/checklist/puntos/{item}', [\App\Http\Controllers\EquipmentChecklistController::class, 'toggleItem'])->middleware('module:mantenimiento,preventivo')->name('checklists.items.toggle');
        Route::get('/checklist/{checklist}', [\App\Http\Controllers\EquipmentChecklistController::class, 'show'])->whereNumber('checklist')->name('checklists.show');
        Route::get('/checklist/{checklist}/foto', [\App\Http\Controllers\EquipmentChecklistController::class, 'photo'])->whereNumber('checklist')->name('checklists.photo');
        Route::post('/checklist/{checklist}/orden', [\App\Http\Controllers\EquipmentChecklistController::class, 'workOrder'])->whereNumber('checklist')->middleware('module:mantenimiento,reparaciones')->name('checklists.work-order');
        Route::get('/equipo/{identifier}/checklist', [\App\Http\Controllers\EquipmentChecklistController::class, 'create'])->middleware('module:mantenimiento,checklist')->name('checklists.create');
        Route::post('/equipos/{vehicle}/checklist', [\App\Http\Controllers\EquipmentChecklistController::class, 'store'])->middleware('module:mantenimiento,checklist')->name('checklists.store');
        Route::get('/escanear', [\App\Http\Controllers\EquipmentQrController::class, 'scan'])->name('equipment-qr.scan');
        Route::get('/equipo/{identifier}', [\App\Http\Controllers\EquipmentQrController::class, 'show'])->name('equipment-qr.show');
        Route::get('/etiquetas-qr', [\App\Http\Controllers\EquipmentQrController::class, 'labels'])->name('equipment-qr.labels');
        Route::get('/equipos/{vehicle}/historial', [\App\Http\Controllers\ServiceOrderController::class, 'equipment'])->name('service-orders.equipment');
        Route::get('/combustible', [\App\Http\Controllers\FluidDispenseController::class, 'index'])->name('fluids.index');
        Route::middleware('module:mantenimiento,combustible')->group(function () {
            Route::post('/combustible', [\App\Http\Controllers\FluidDispenseController::class, 'store'])->name('fluids.store');
            Route::delete('/combustible/{dispense}', [\App\Http\Controllers\FluidDispenseController::class, 'destroy'])->name('fluids.destroy');
        });
        Route::get('/reparaciones', [\App\Http\Controllers\RepairController::class, 'index'])->name('repairs.index');
        Route::get('/codigos-falla', [\App\Http\Controllers\FailureCodeController::class, 'index'])->name('failure-codes.index');
        Route::get('/indicadores', [\App\Http\Controllers\MaintenanceKpiController::class, 'index'])->name('maintenance.kpis');
        Route::get('/costos', [\App\Http\Controllers\MaintenanceCostController::class, 'index'])->name('maintenance.costs');
        Route::get('/rendimiento-combustible', [\App\Http\Controllers\FuelEfficiencyController::class, 'index'])->name('maintenance.fuel-efficiency');
        Route::middleware('module:mantenimiento,reparaciones')->group(function () {
            Route::get('/reparaciones/nueva', [\App\Http\Controllers\RepairController::class, 'create'])->name('repairs.create');
            Route::post('/reparaciones', [\App\Http\Controllers\RepairController::class, 'store'])->name('repairs.store');
            Route::get('/reparaciones/{repair}/editar', [\App\Http\Controllers\RepairController::class, 'edit'])->name('repairs.edit');
            Route::put('/reparaciones/{repair}', [\App\Http\Controllers\RepairController::class, 'update'])->name('repairs.update');
            Route::patch('/reparaciones/{repair}/cerrar', [\App\Http\Controllers\RepairController::class, 'close'])->name('repairs.close');
            Route::patch('/reparaciones/{repair}/estado', [\App\Http\Controllers\RepairController::class, 'changeStatus'])->name('repairs.status');
            Route::patch('/reparaciones/{repair}/componente', [\App\Http\Controllers\RepairController::class, 'assignComponent'])->name('repairs.component');
            Route::patch('/reparaciones/{repair}/falla', [\App\Http\Controllers\RepairController::class, 'classify'])->name('repairs.classify');
            Route::post('/preventivo/ordenes', [\App\Http\Controllers\PreventiveController::class, 'storeWorkOrders'])->name('preventive.work-orders.store');
            Route::post('/codigos-falla', [\App\Http\Controllers\FailureCodeController::class, 'store'])->name('failure-codes.store');
            Route::patch('/codigos-falla/{failureCode}', [\App\Http\Controllers\FailureCodeController::class, 'toggle'])->name('failure-codes.toggle');
        });
        Route::get('/reparaciones/{repair}', [\App\Http\Controllers\RepairController::class, 'show'])->name('repairs.show');
        Route::get('/reparaciones/{repair}/imprimir', [\App\Http\Controllers\RepairController::class, 'print'])->name('repairs.print');
    });

    // Servicios externos: Mantenimiento los registra; Compras también los consulta y complementa.
    Route::prefix('mantenimiento')->middleware('section:servicios_externos')->group(function () {
        Route::get('/servicios-externos', [\App\Http\Controllers\ServiceOrderController::class, 'index'])->name('service-orders.index');
        Route::get('/servicios-externos/{serviceOrder}', [\App\Http\Controllers\ServiceOrderController::class, 'show'])->name('service-orders.show');
        Route::get('/servicios-externos/{serviceOrder}/imprimir', [\App\Http\Controllers\ServiceOrderController::class, 'print'])->name('service-orders.print');
        Route::patch('/servicios-externos/{serviceOrder}/complementar', [\App\Http\Controllers\ServiceOrderController::class, 'complete'])->name('service-orders.complete');
    });

    Route::prefix('administracion')->group(function () {
        Route::middleware('section:administracion')->group(function () {
            Route::get('/vehiculos/{vehicle}/documentos/{document}', [VehicleController::class, 'document'])->name('vehicles.document');
            Route::get('/vehiculos', [VehicleController::class, 'index'])->name('vehicles.index');
            Route::middleware('module:administracion,editar')->group(function () {
                Route::get('/vehiculos-csv/plantilla', [BulkImportController::class, 'template'])
                    ->defaults('type', 'vehicles')
                    ->name('vehicles.import.template');
                Route::post('/vehiculos-csv', [BulkImportController::class, 'store'])
                    ->defaults('type', 'vehicles')
                    ->name('vehicles.import.store');
                Route::resource('vehiculos', VehicleController::class)
                    ->parameters(['vehiculos' => 'vehicle'])
                    ->names('vehicles')
                    ->only(['create', 'store', 'edit', 'update']);
            });
        });

        Route::middleware(['role:superadmin', 'section:administracion'])->group(function () {
            Route::delete('/vehiculos/{vehicle}', VehicleDestroyController::class)->name('vehicles.destroy');
        });
    });

    // Registro de Sistemas: servicios y detectores, con sus avances. Las gráficas están en panels.sistemas.
    Route::prefix('sistemas')->middleware(['section:configuracion', \App\Http\Middleware\SystemsOnly::class])->group(function () {
        Route::post('/servicios/importar', [\App\Http\Controllers\ItServiceController::class, 'import'])->name('it-services.import');
        Route::resource('servicios', \App\Http\Controllers\ItServiceController::class)->parameters(['servicios' => 'service'])
            ->names('it-services')->only(['index', 'store', 'edit', 'update']);
        Route::resource('detectores', \App\Http\Controllers\DetectorFailureController::class)->parameters(['detectores' => 'failure'])
            ->names('detector-failures')->only(['index', 'store', 'edit', 'update']);
        Route::post('/servicios/{service}/avances', [\App\Http\Controllers\SystemsProgressController::class, 'service'])->name('it-services.progress');
        Route::post('/detectores/{failure}/avances', [\App\Http\Controllers\SystemsProgressController::class, 'detector'])->name('detector-failures.progress');
    });

    // Compromisos de la reunión diaria: el controlador limita a los del área o asignados; las minutas completas piden permiso.
    Route::prefix('compromisos')->controller(\App\Http\Controllers\CommitmentController::class)->name('commitments.')->group(function () {
        Route::middleware('module:compromisos,administrar')->group(function () {
            Route::get('/cargar', 'import')->name('import');
            Route::post('/cargar', 'preview')->name('preview');
            Route::post('/cargar/confirmar', 'store')->name('store');
            Route::get('/descargar', 'download')->name('download');
        });
        Route::middleware('section:compromisos')->group(function () {
            Route::get('/minutas', 'minutes')->name('minutes');
            Route::get('/minutas/{minute}', 'minute')->name('minute');
        });
        Route::get('/', 'index')->name('index');
        Route::get('/{commitment}', 'show')->whereNumber('commitment')->name('show');
        Route::patch('/{commitment}', 'update')->whereNumber('commitment')->name('update');
    });

    Route::prefix('proyectos')->middleware('section:proyectos')->group(function () {
        Route::get('/', [\App\Http\Controllers\ProjectController::class, 'index'])->name('projects.index');
        Route::get('/{project}', [\App\Http\Controllers\ProjectController::class, 'show'])->name('projects.show');
        Route::get('/{project}/autorizaciones/{authorization}/documento', [\App\Http\Controllers\ProjectAuthorizationController::class, 'document'])->scopeBindings()->name('projects.authorizations.document');
        Route::get('/{project}/autorizaciones/{authorization}/formato', [\App\Http\Controllers\ProjectAuthorizationController::class, 'format'])->scopeBindings()->name('projects.authorizations.format');
        Route::get('/{project}/autorizaciones/{authorization}/justificacion', [\App\Http\Controllers\ProjectAuthorizationController::class, 'justification'])->scopeBindings()->name('projects.authorizations.justification');
        Route::middleware('module:proyectos,capturar')->group(function () {
            Route::post('/', [\App\Http\Controllers\ProjectController::class, 'store'])->name('projects.store');
            Route::post('/formato', [\App\Http\Controllers\ProjectAuthorizationController::class, 'store'])->name('projects.format.store');
            Route::post('/{project}/formato', [\App\Http\Controllers\ProjectAuthorizationController::class, 'store'])->name('projects.format.update');
            Route::post('/{project}/autorizaciones/{authorization}/reenviar', [\App\Http\Controllers\ProjectAuthorizationController::class, 'resend'])->scopeBindings()->name('projects.authorizations.resend');
            Route::put('/{project}', [\App\Http\Controllers\ProjectController::class, 'update'])->name('projects.update');
            Route::post('/{project}/conceptos', [\App\Http\Controllers\ProjectController::class, 'storeItem'])->name('projects.items.store');
            Route::put('/{project}/conceptos/{item}', [\App\Http\Controllers\ProjectController::class, 'updateItem'])->scopeBindings()->name('projects.items.update');
            Route::delete('/{project}/conceptos/{item}', [\App\Http\Controllers\ProjectController::class, 'destroyItem'])->scopeBindings()->name('projects.items.destroy');
        });
    });

    // Herramientas del departamento de Sistemas (departamento Sistemas o superadmin). Mismas URL: hay enlaces en correos ya enviados.
    Route::prefix('configuracion')->middleware(['section:configuracion', \App\Http\Middleware\SystemsOnly::class])->group(function () {
        Route::get('/tailscale', [\App\Http\Controllers\TailscaleController::class, 'index'])->name('tailscale.index');
        Route::get('/starlink', [\App\Http\Controllers\StarlinkMonitorController::class, 'index'])->name('starlink.index');
        Route::post('/starlink', [\App\Http\Controllers\StarlinkMonitorController::class, 'store'])->name('starlink.store');
        Route::post('/starlink/{terminal}/clave', [\App\Http\Controllers\StarlinkMonitorController::class, 'regenerate'])->name('starlink.regenerate');
        Route::get('/consumibles', [\App\Http\Controllers\ItConsumableController::class, 'index'])->name('it-consumables.index');
        Route::post('/consumibles', [\App\Http\Controllers\ItConsumableController::class, 'store'])->name('it-consumables.store');
        Route::post('/consumibles/movimientos', [\App\Http\Controllers\ItConsumableController::class, 'move'])->name('it-consumables.move');
        Route::get('/equipos', [EquipmentCustodyController::class, 'index'])->name('equipment-custodies.index');
        Route::post('/equipos', [EquipmentCustodyController::class, 'store'])->name('equipment-custodies.store');
        Route::patch('/equipos/{equipmentCustody}/cancelar', [EquipmentCustodyController::class, 'cancel'])->name('equipment-custodies.cancel');
        Route::post('/equipos/{equipmentCustody}/reenviar', [EquipmentCustodyController::class, 'resend'])->name('equipment-custodies.resend');
        Route::post('/equipos/{equipmentCustody}/resguardo', [EquipmentCustodyController::class, 'uploadPhysicalRecord'])->name('equipment-custodies.physical-record.store');
        Route::get('/equipos/{equipmentCustody}/documento', [EquipmentCustodyController::class, 'document'])->name('equipment-custodies.document');
        Route::get('/equipos/{equipmentCustody}/resguardo', [EquipmentCustodyController::class, 'physicalRecord'])->name('equipment-custodies.physical-record');
        Route::get('/equipos/exportar-excel/{type}', [EquipmentCustodyController::class, 'exportExcel'])->name('equipment-custodies.export.excel');
    });

    // Configuración del sistema: solo superadmin.
    Route::prefix('configuracion')->middleware('role:superadmin')->group(function () {
        Route::resource('centros-costos', CostCenterController::class)
            ->parameters(['centros-costos' => 'costCenter'])
            ->names('cost-centers')
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::get('/cargas-masivas', [BulkImportController::class, 'index'])->name('bulk-imports.index');
        Route::get('/cargas-masivas/plantillas/{type}', [BulkImportController::class, 'template'])->name('bulk-imports.template');
        Route::post('/cargas-masivas/bajas-personal/sisad', [BulkImportController::class, 'storeSisadTerminations'])->name('bulk-imports.terminations.sisad.store');
        Route::post('/cargas-masivas/personal/sisad', [BulkImportController::class, 'storeSisad'])->name('bulk-imports.sisad.store');
        Route::post('/cargas-masivas/{type}', [BulkImportController::class, 'store'])->name('bulk-imports.store');
        Route::get('/tabla-vacaciones', [VacationPolicyController::class, 'index'])->name('vacation-policies.index');
        Route::put('/tabla-vacaciones', [VacationPolicyController::class, 'updateTable'])->name('vacation-policies.update-table');
        Route::get('/registros', [\App\Http\Controllers\RecordAdministrationController::class, 'index'])->name('records.index');
        Route::delete('/registros/{table}', [\App\Http\Controllers\RecordAdministrationController::class, 'destroy'])->name('records.destroy');
        Route::get('/bitacora', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index');
        Route::get('/chat', [\App\Http\Controllers\ChatSettingsController::class, 'index'])->name('chat-settings.index');
        Route::put('/chat', [\App\Http\Controllers\ChatSettingsController::class, 'toggle'])->name('chat-settings.toggle');
        Route::patch('/chat/usuarios', [\App\Http\Controllers\ChatSettingsController::class, 'updateUsers'])->name('chat-settings.users');
        Route::get('/notificaciones', [\App\Http\Controllers\NotificationSettingsController::class, 'index'])->name('notification-settings.index');
        Route::put('/notificaciones', [\App\Http\Controllers\NotificationSettingsController::class, 'update'])->name('notification-settings.update');
        Route::post('/notificaciones/{kind}/prueba', [\App\Http\Controllers\NotificationSettingsController::class, 'test'])->name('notification-settings.test');
        Route::get('/asistente', [\App\Http\Controllers\AssistantController::class, 'settings'])->name('assistant-settings.index');
        Route::put('/asistente', [\App\Http\Controllers\AssistantController::class, 'toggle'])->name('assistant-settings.toggle');
        Route::resource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'user'])
            ->names('users')
            ->only(['index', 'create', 'store', 'edit', 'update']);
        Route::patch('/usuarios/{user}/permisos', [UserController::class, 'updatePermissions'])->name('users.permissions');
        Route::patch('/usuarios-seleccionados', [UserController::class, 'bulk'])->name('users.bulk');
        Route::prefix('invitaciones')->name('user-invitations.')->controller(\App\Http\Controllers\UserInvitationController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/enviar-pendientes', 'sendPending')->name('send-pending');
            Route::get('/{invitation}', 'show')->name('show');
            Route::delete('/{invitation}', 'destroy')->name('destroy');
            Route::post('/{invitation}/reenviar', 'resend')->name('resend');
            Route::post('/{invitation}/aceptar', 'accept')->name('accept');
            Route::post('/{invitation}/denegar', 'reject')->name('reject');
        });
    });

    Route::prefix('rrhh')->group(function () {
        Route::middleware('section:rrhh')->group(function () {
            Route::get('/', [HumanResourcesController::class, 'index'])->name('hr.index');
            Route::get('/personal', [PersonnelController::class, 'index'])->name('personnel.index');
            Route::middleware('module:rrhh,personal')->group(function () {
                Route::resource('personal', PersonnelController::class)
                    ->parameters(['personal' => 'personnel'])
                    ->names('personnel')
                    ->only(['create', 'store', 'edit', 'update']);
                Route::patch('/personal/{personnel}/deactivate', [PersonnelController::class, 'deactivate'])->name('personnel.deactivate');
                Route::patch('/personal/{personnel}/reactivate', [PersonnelController::class, 'reactivate'])->name('personnel.reactivate');
                Route::post('/personal/{personnel}/beneficiarios', [PersonnelController::class, 'storeBeneficiary'])->name('personnel.beneficiaries.store');
                Route::delete('/personal/{personnel}/beneficiarios/{beneficiary}', [PersonnelController::class, 'destroyBeneficiary'])->name('personnel.beneficiaries.destroy');
                Route::post('/personal/{personnel}/nombramientos', [PersonnelController::class, 'storeAppointment'])->name('personnel.appointments.store');
                Route::delete('/personal/{personnel}/nombramientos/{appointment}', [PersonnelController::class, 'destroyAppointment'])->name('personnel.appointments.destroy');
                Route::post('/personal/{personnel}/documentos', [PersonnelController::class, 'storeDocument'])->name('personnel.documents.store');
                Route::patch('/personal/{personnel}/documentos/{type}/no-aplica', [PersonnelController::class, 'toggleDocumentNotApplicable'])->name('personnel.documents.not-applicable');
                Route::delete('/personal/{personnel}/documentos/{document}', [PersonnelController::class, 'destroyDocument'])->name('personnel.documents.destroy');
            });
            Route::get('/personal/{personnel}/expediente', [PersonnelController::class, 'fileSheet'])->name('personnel.file-sheet');
            Route::get('/personal/{personnel}/foto', [PersonnelController::class, 'photo'])->name('personnel.photo');
            Route::get('/personal/{personnel}/documentos/{document}', [PersonnelController::class, 'document'])->name('personnel.documents.show');
            Route::get('/personal/{personnel}/nombramientos/{appointment}/carta', [PersonnelController::class, 'appointmentLetter'])->name('personnel.appointments.letter');
            Route::middleware('module:rrhh,personal')->group(function () {
                Route::get('/capacitaciones/nueva', [\App\Http\Controllers\TrainingController::class, 'create'])->name('trainings.create');
                Route::post('/capacitaciones', [\App\Http\Controllers\TrainingController::class, 'store'])->name('trainings.store');
                Route::get('/capacitaciones/{training}/editar', [\App\Http\Controllers\TrainingController::class, 'edit'])->name('trainings.edit');
                Route::put('/capacitaciones/{training}', [\App\Http\Controllers\TrainingController::class, 'update'])->name('trainings.update');
                Route::delete('/capacitaciones/{training}', [\App\Http\Controllers\TrainingController::class, 'destroy'])->name('trainings.destroy');
                Route::post('/capacitaciones/{training}/asistentes', [\App\Http\Controllers\TrainingController::class, 'addAttendees'])->name('trainings.attendees.store');
                Route::delete('/capacitaciones/{training}/asistentes/{personnel}', [\App\Http\Controllers\TrainingController::class, 'removeAttendee'])->name('trainings.attendees.destroy');
            });
            Route::get('/capacitaciones', [\App\Http\Controllers\TrainingController::class, 'index'])->name('trainings.index');
            Route::get('/capacitaciones/{training}', [\App\Http\Controllers\TrainingController::class, 'show'])->name('trainings.show');
            Route::get('/capacitaciones/{training}/dc3', [\App\Http\Controllers\TrainingController::class, 'dc3'])->name('trainings.dc3');
            Route::get('/cardex', [CardexController::class, 'index'])->name('cardex.index');
            Route::middleware('module:rrhh,cardex')->group(function () {
                Route::post('/cardex', [CardexController::class, 'store'])->name('cardex.store');
                Route::get('/cardex/importar', [CardexImportController::class, 'index'])->name('cardex.import.index');
                Route::get('/cardex/importar/plantilla', [CardexImportController::class, 'template'])->name('cardex.import.template');
                Route::post('/cardex/importar', [CardexImportController::class, 'store'])->name('cardex.import.store');
            });
            Route::prefix('reportes')->name('hr-reports.')->controller(\App\Http\Controllers\HrReportController::class)->group(function () {
                Route::get('/expedientes', 'files')->name('files');
                Route::get('/altas-bajas', 'movements')->name('movements');
                Route::get('/plantilla', 'headcount')->name('headcount');
                Route::get('/contratos', 'contracts')->name('contracts');
                Route::get('/cumpleanos', 'birthdays')->name('birthdays');
            });
            Route::get('/registrosComedor', [ComedorController::class, 'records'])->name('comedor.records');
            Route::get('/asistencia', [\App\Http\Controllers\AttendanceController::class, 'daily'])->name('attendance.daily');
            Route::get('/asistencia/periodo', [\App\Http\Controllers\AttendanceController::class, 'period'])->name('attendance.period');
            Route::get('/asistencia/turnos', [\App\Http\Controllers\AttendanceController::class, 'shifts'])->name('attendance.shifts');
            Route::post('/asistencia/cardex', [\App\Http\Controllers\AttendanceController::class, 'toCardex'])->middleware('module:rrhh,cardex')->name('attendance.to-cardex');
            Route::get('/asistencia/dispositivos', [\App\Http\Controllers\AttendanceKioskController::class, 'devices'])->name('attendance.devices');
            Route::get('/asistencia/checadas/{punch}/foto', [\App\Http\Controllers\AttendanceKioskController::class, 'photo'])->name('attendance.punch-photo');
            Route::middleware('module:rrhh,personal')->controller(\App\Http\Controllers\AttendanceKioskController::class)->group(function () {
                Route::post('/asistencia/dispositivos', 'storeDevice')->name('attendance.devices.store');
                Route::post('/asistencia/dispositivos/{device}/enlace', 'newLink')->name('attendance.devices.link');
                Route::patch('/asistencia/dispositivos/{device}/revocar', 'revoke')->name('attendance.devices.revoke');
            });
            Route::middleware('module:rrhh,personal')->group(function () {
                Route::post('/asistencia/turnos', [\App\Http\Controllers\AttendanceController::class, 'storeShift'])->name('attendance.shifts.store');
                Route::put('/asistencia/turnos/{shift}', [\App\Http\Controllers\AttendanceController::class, 'updateShift'])->name('attendance.shifts.update');
                Route::post('/asistencia/turnos/asignar', [\App\Http\Controllers\AttendanceController::class, 'assignShift'])->name('attendance.shifts.assign');
            });
        });

        // Nóminas: permiso propio y confidencial; ver config/modules.php.
        Route::prefix('nominas')->name('payroll.')->middleware('section:nominas')->scopeBindings()->group(function () {
            Route::controller(\App\Http\Controllers\PayrollSettingsController::class)->middleware('module:nominas,configurar')->group(function () {
                Route::get('/trabajadores', 'workers')->name('workers');
                Route::put('/trabajadores', 'saveWorkers')->name('workers.bulk');
                Route::put('/trabajadores/{personnel}', 'saveWorker')->name('workers.update');
                Route::get('/valores', 'settings')->name('settings');
                Route::post('/valores', 'saveParameters')->name('parameters.store');
                Route::post('/conceptos', 'saveConcept')->name('concepts.store');
                Route::put('/conceptos/{concept}', 'saveConcept')->name('concepts.update');
            });
            Route::controller(\App\Http\Controllers\PayrollSettingsController::class)->middleware('module:nominas,calcular')->group(function () {
                Route::get('/fijos', 'recurrings')->name('recurrings');
                Route::post('/fijos', 'storeRecurring')->name('recurrings.store');
                Route::patch('/fijos/{recurring}', 'toggleRecurring')->name('recurrings.toggle');
            });
            Route::controller(\App\Http\Controllers\PayrollRunController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/acumulados', 'accumulated')->name('accumulated');
                Route::middleware('module:nominas,calcular')->group(function () {
                    Route::post('/', 'store')->name('store');
                    Route::put('/{run}/incidencias', 'incidents')->name('incidents');
                    Route::post('/{run}/recalcular', 'recalculate')->name('recalculate');
                    Route::post('/{run}/pre-nominas', 'applyPresheets')->name('presheets');
                    Route::delete('/{run}', 'destroy')->name('destroy');
                    Route::post('/{run}/recibos/{slip}/movimientos', 'movement')->name('slips.movement');
                    Route::delete('/{run}/recibos/{slip}', 'removeSlip')->name('slips.destroy');
                    Route::get('/{run}/comparar', 'compare')->name('compare');
                    Route::post('/{run}/comparar', 'compareFile')->name('compare.file');
                });
                Route::patch('/{run}/estado', 'status')->middleware('module:nominas,cerrar')->name('status');
                Route::get('/{run}', 'show')->name('show');
                Route::get('/{run}/imprimir', 'receipts')->name('receipts');
                Route::get('/{run}/efectivo', 'cash')->name('cash');
                Route::get('/{run}/exportar/{kind}', 'export')->name('export');
                Route::get('/{run}/recibos/{slip}', 'slip')->name('slip');
            });
        });

        // Pre-nómina: la unidad captura incidencias sin ver sueldos.
        Route::prefix('pre-nomina')->name('presheets.')->middleware('section:prenomina')->controller(\App\Http\Controllers\PayrollPresheetController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::controller(\App\Http\Controllers\PayrollPresheetSettingsController::class)->middleware('module:prenomina,configurar')->group(function () {
                Route::get('/configuracion', 'index')->name('settings');
                Route::put('/configuracion', 'rule')->name('rule');
                Route::put('/fecha-limite/{week}', 'week')->name('week');
                Route::post('/designados', 'store')->name('designees.store');
                Route::delete('/designados/{designee}', 'destroy')->name('designees.destroy');
            });
            Route::get('/{unit}/{week}', 'edit')->name('edit');
            Route::put('/{unit}/{week}', 'update')->middleware('module:prenomina,capturar')->name('update');
            Route::patch('/{unit}/{week}/devolver', 'reopen')->middleware('module:prenomina,devolver')->name('reopen');
        });

        // Reclutamiento: permiso propio, para que las unidades capturen sin entrar a los expedientes.
        Route::prefix('reclutamiento')->name('recruitment.')->middleware('section:reclutamiento')->group(function () {
            Route::get('/', [\App\Http\Controllers\RecruitmentController::class, 'index'])->name('index');
            Route::get('/altas-bajas', [\App\Http\Controllers\RecruitmentController::class, 'movements'])->name('movements');
            Route::get('/reportes', [\App\Http\Controllers\RecruitmentController::class, 'reports'])->name('reports');
            Route::middleware('module:reclutamiento,capturar')->group(function () {
                Route::resource('vacantes', \App\Http\Controllers\JobVacancyController::class)->parameters(['vacantes' => 'vacancy'])->names('vacancies')->only(['create', 'store', 'edit', 'update']);
                Route::resource('postulantes', \App\Http\Controllers\JobCandidateController::class)->parameters(['postulantes' => 'candidate'])->names('candidates')->only(['create', 'store', 'edit', 'update', 'destroy']);
                Route::put('/postulantes/{candidate}/etapas', [\App\Http\Controllers\JobCandidateController::class, 'stages'])->name('candidates.stages');
                Route::patch('/postulantes/{candidate}/estado', [\App\Http\Controllers\JobCandidateController::class, 'status'])->name('candidates.status');
                Route::post('/medicos', [\App\Http\Controllers\MedicalAppointmentController::class, 'store'])->name('exams.store');
                Route::patch('/medicos/{appointment}', [\App\Http\Controllers\MedicalAppointmentController::class, 'update'])->name('exams.update');
            });
            Route::post('/postulantes/{candidate}/ligar', [\App\Http\Controllers\JobCandidateController::class, 'link'])->middleware('module:rrhh,personal')->name('candidates.link');
            Route::get('/vacantes', [\App\Http\Controllers\JobVacancyController::class, 'index'])->name('vacancies.index');
            Route::get('/postulantes', [\App\Http\Controllers\JobCandidateController::class, 'index'])->name('candidates.index');
            Route::get('/postulantes/{candidate}', [\App\Http\Controllers\JobCandidateController::class, 'show'])->name('candidates.show');
            Route::get('/medicos', [\App\Http\Controllers\MedicalAppointmentController::class, 'index'])->name('exams.index');
            Route::controller(\App\Http\Controllers\RecruitmentCatalogController::class)->prefix('catalogos')->group(function () {
                Route::get('/perfiles', 'profiles')->name('profiles.index');
                Route::get('/unidades', 'units')->name('units.index');
                Route::middleware('module:reclutamiento,catalogos')->group(function () {
                    Route::post('/perfiles', 'saveProfile')->name('profiles.store');
                    Route::put('/perfiles/{profile}', 'saveProfile')->name('profiles.update');
                    Route::post('/unidades', 'storeUnit')->name('units.store');
                    Route::put('/unidades/{unit}', 'updateUnit')->name('units.update');
                });
                Route::middleware('module:reclutamiento,tabuladores')->group(function () {
                    Route::get('/tabuladores', 'scales')->name('scales.index');
                    Route::post('/tabuladores', 'saveScale')->name('scales.store');
                    Route::delete('/tabuladores/{scale}', 'destroyScale')->name('scales.destroy');
                });
            });
        });

        Route::middleware(['role:superadmin', 'section:rrhh'])->group(function () {
            Route::delete('/personal/{personnel}', [PersonnelController::class, 'destroy'])->name('personnel.destroy');
        });
    });

    Route::prefix('almacen')->group(function () {
        Route::delete('/entradas-salidas/materiales/{part}', [WarehouseMovementController::class, 'destroyMaterial'])
            ->middleware(['role:superadmin', 'section:almacen'])->name('warehouse.materials.destroy');
        Route::middleware('section:almacen')->group(function () {
            Route::get('/entradas-salidas', [WarehouseMovementController::class, 'index'])->name('warehouse.movements');
            Route::get('/materiales', [WarehouseMovementController::class, 'inventory'])->name('warehouse.inventory');
            Route::patch('/materiales/entradas/{entryMaterial}/ubicacion', [WarehouseMovementController::class, 'updateMaterialLocation'])->middleware('module:almacen,ubicaciones')->name('warehouse.materials.location');
            Route::get('/reportes', [WarehouseReportController::class, 'index'])->name('warehouse.reports.index');
            Route::get('/reportes/exportar', [WarehouseReportController::class, 'export'])->name('warehouse.reports.export');
            Route::get('/reportes/exportar-excel', [WarehouseReportController::class, 'exportExcel'])->name('warehouse.reports.export-excel');
            Route::get('/ubicaciones', [WarehouseLocationController::class, 'index'])->name('warehouse.locations.index');
            Route::post('/ubicaciones', [WarehouseLocationController::class, 'store'])->middleware('module:almacen,ubicaciones')->name('warehouse.locations.store');
            Route::patch('/ubicaciones/{warehouseLocation}', [WarehouseLocationController::class, 'update'])->middleware('module:almacen,ubicaciones')->name('warehouse.locations.update');
            Route::get('/pacman/puntajes', [PacmanScoreController::class, 'index'])->name('warehouse.pacman-scores.index');
            Route::post('/pacman/puntajes', [PacmanScoreController::class, 'store'])->name('warehouse.pacman-scores.store');
            Route::get('/entradas-salidas/salidas/{warehouseMaterialExit}/vale', [WarehouseMovementController::class, 'voucher'])->name('warehouse.material-exits.voucher');
        });

        Route::middleware('section:almacen')->group(function () {
            Route::get('/recepciones', [\App\Http\Controllers\PurchaseOrderReceiptController::class, 'index'])->name('warehouse.receipts.index');
            Route::get('/historial-sisad', [\App\Http\Controllers\LegacyWarehouseHistoryController::class, 'index'])->name('warehouse.legacy-history');
            Route::get('/salidas/nueva', [\App\Http\Controllers\WarehouseExitController::class, 'create'])->middleware('module:almacen,salidas')->name('warehouse.exits.create');
            Route::get('/epp/nueva', [\App\Http\Controllers\WarehouseExitController::class, 'createEpp'])->middleware('module:almacen,salidas')->name('warehouse.epp.create');
            Route::post('/salidas', [\App\Http\Controllers\WarehouseExitController::class, 'store'])->middleware('module:almacen,salidas')->name('warehouse.exits.store');
            Route::get('/salidas/{folio}/vale', [\App\Http\Controllers\WarehouseExitController::class, 'voucher'])->name('warehouse.exits.voucher');
            Route::post('/salidas/{folio}/devolucion', [\App\Http\Controllers\WarehouseExitController::class, 'returnMaterials'])->middleware('module:almacen,entradas')->name('warehouse.exits.return');
            Route::patch('/salidas/{folio}/entregado', [\App\Http\Controllers\WarehouseExitController::class, 'delivered'])->middleware('module:almacen,salidas')->name('warehouse.exits.delivered');
            Route::get('/traspasos', [\App\Http\Controllers\WarehouseTransferController::class, 'index'])->name('warehouse.transfers.index');
            Route::get('/valorizado', [\App\Http\Controllers\WarehouseValuationController::class, 'index'])->name('warehouse.valuation');
            Route::get('/kardex', [\App\Http\Controllers\WarehouseKardexController::class, 'index'])->name('warehouse.kardex');
            Route::get('/entradas-periodo', [\App\Http\Controllers\WarehouseEntryReportController::class, 'index'])->name('warehouse.entry-report');
            Route::get('/entradas/{warehouseEntry}/imprimir', [\App\Http\Controllers\WarehouseEntryReportController::class, 'print'])->name('warehouse.entries.print');
            Route::get('/etiquetas', [\App\Http\Controllers\WarehouseLabelController::class, 'index'])->name('warehouse.labels');
            Route::get('/materiales/{part}/ficha', [\App\Http\Controllers\WarehouseMaterialCardController::class, 'show'])->name('warehouse.material-card');
            Route::put('/materiales/{part}/ficha', [\App\Http\Controllers\WarehouseMaterialCardController::class, 'update'])->middleware('module:almacen,materiales')->name('warehouse.material-card.update');
            Route::post('/materiales/{part}/foto', [\App\Http\Controllers\WarehouseMaterialCardController::class, 'photo'])->middleware('module:almacen,materiales')->name('warehouse.material-card.photo');
            Route::post('/materiales/{part}/equivalencias', [\App\Http\Controllers\WarehouseMaterialCardController::class, 'storeEquivalence'])->middleware('module:almacen,materiales')->name('warehouse.material-card.equivalences.store');
            Route::delete('/materiales/{part}/equivalencias/{equivalence}', [\App\Http\Controllers\WarehouseMaterialCardController::class, 'destroyEquivalence'])->middleware('module:almacen,materiales')->name('warehouse.material-card.equivalences.destroy');
            Route::get('/minimos', [\App\Http\Controllers\WarehouseStockAlertController::class, 'index'])->name('warehouse.stock-alerts');
            Route::patch('/minimos/{part}', [\App\Http\Controllers\WarehouseStockAlertController::class, 'updateLevel'])->middleware('module:almacen,inventario')->name('warehouse.stock-levels.update');
            Route::post('/minimos/requisicion', [\App\Http\Controllers\WarehouseStockAlertController::class, 'requisition'])->middleware('module:almacen,inventario')->name('warehouse.stock-alerts.requisition');
            Route::get('/inventario-fisico', [\App\Http\Controllers\InventoryCountController::class, 'index'])->name('warehouse.counts.index');
            Route::post('/inventario-fisico', [\App\Http\Controllers\InventoryCountController::class, 'store'])->middleware('module:almacen,inventario')->name('warehouse.counts.store');
            Route::get('/inventario-fisico/{inventoryCount}', [\App\Http\Controllers\InventoryCountController::class, 'show'])->name('warehouse.counts.show');
            Route::get('/inventario-fisico/{inventoryCount}/csv', [\App\Http\Controllers\InventoryCountController::class, 'export'])->name('warehouse.counts.export');
            Route::patch('/inventario-fisico/{inventoryCount}/partidas', [\App\Http\Controllers\InventoryCountController::class, 'saveLines'])->middleware('module:almacen,inventario')->name('warehouse.counts.lines');
            Route::post('/inventario-fisico/{inventoryCount}/csv', [\App\Http\Controllers\InventoryCountController::class, 'import'])->middleware('module:almacen,inventario')->name('warehouse.counts.import');
            Route::patch('/inventario-fisico/{inventoryCount}/aplicar', [\App\Http\Controllers\InventoryCountController::class, 'apply'])->middleware('module:almacen,inventario')->name('warehouse.counts.apply');
            Route::patch('/inventario-fisico/{inventoryCount}/cancelar', [\App\Http\Controllers\InventoryCountController::class, 'cancel'])->middleware('module:almacen,inventario')->name('warehouse.counts.cancel');
            Route::get('/sin-movimiento', [\App\Http\Controllers\WarehouseValuationController::class, 'idle'])->name('warehouse.idle');
            Route::get('/costo-salidas', [\App\Http\Controllers\WarehouseValuationController::class, 'exitCosts'])->name('warehouse.exit-costs');
            Route::get('/traspasos/nuevo', [\App\Http\Controllers\WarehouseTransferController::class, 'create'])->middleware('module:almacen,salidas')->name('warehouse.transfers.create');
            Route::post('/traspasos', [\App\Http\Controllers\WarehouseTransferController::class, 'store'])->middleware('module:almacen,salidas')->name('warehouse.transfers.store');
            Route::get('/traspasos/{warehouseTransfer}', [\App\Http\Controllers\WarehouseTransferController::class, 'show'])->whereNumber('warehouseTransfer')->name('warehouse.transfers.show');
            Route::patch('/traspasos/{warehouseTransfer}/recibir', [\App\Http\Controllers\WarehouseTransferController::class, 'receive'])->middleware('module:almacen,entradas')->name('warehouse.transfers.receive');
            Route::patch('/traspasos/{warehouseTransfer}/cancelar', [\App\Http\Controllers\WarehouseTransferController::class, 'cancel'])->middleware('module:almacen,salidas')->name('warehouse.transfers.cancel');
            Route::get('/recepciones/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderReceiptController::class, 'create'])->middleware('module:almacen,entradas')->name('warehouse.receipts.create');
            Route::post('/recepciones/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderReceiptController::class, 'store'])->middleware('module:almacen,entradas')->name('warehouse.receipts.store');
        });

        Route::middleware('section:almacen')->group(function () {
            Route::post('/entradas-salidas/materiales', [WarehouseMovementController::class, 'storeMaterial'])->middleware('module:almacen,entradas')->name('warehouse.materials.store');
            Route::post('/entradas-salidas/salidas', [WarehouseMovementController::class, 'storeMaterialExit'])->middleware('module:almacen,salidas')->name('warehouse.material-exits.store');
            Route::patch('/entradas-salidas/salidas/{warehouseMaterialExit}/recibido', [WarehouseMovementController::class, 'markExitDelivered'])->middleware('module:almacen,salidas')->name('warehouse.material-exits.delivered');
            Route::put('/entradas-salidas/materiales/{part}', [WarehouseMovementController::class, 'updateMaterial'])->middleware('module:almacen,materiales')->name('warehouse.materials.update');
        });

        Route::middleware('section:refacciones')->group(function () {
            Route::get('/refacciones', [\App\Http\Controllers\PartController::class, 'index'])->name('parts.index');
        });

        Route::middleware('module:almacen,materiales')->group(function () {
            Route::get('/refacciones/create', [\App\Http\Controllers\PartController::class, 'create'])->name('parts.create');
            Route::post('/refacciones', [\App\Http\Controllers\PartController::class, 'store'])->name('parts.store');
            Route::get('/refacciones/{part}/edit', [\App\Http\Controllers\PartController::class, 'edit'])->name('parts.edit');
            Route::put('/refacciones/{part}', [\App\Http\Controllers\PartController::class, 'update'])->name('parts.update');
        });
    });

    Route::prefix('compras')->group(function () {
        Route::middleware('section:pendientes')->group(function () {
            Route::get('/pendientes', [RequisitionController::class, 'pending'])->name('requisitions.pending');
        });

        Route::middleware('module:compras,estatus')->group(function () {
            Route::patch('/requisiciones/{requisition}/estatus', [RequisitionController::class, 'updateStatus'])->name('requisitions.status');
        });

        Route::middleware('module:compras,proveedores')->group(function () {
            Route::get('/proveedores/nuevo', [\App\Http\Controllers\SupplierController::class, 'create'])->name('suppliers.create');
            Route::post('/proveedores', [\App\Http\Controllers\SupplierController::class, 'store'])->name('suppliers.store');
            Route::post('/proveedores/importar-bancos', [\App\Http\Controllers\SupplierController::class, 'importBanks'])->name('suppliers.import-banks');
            Route::get('/proveedores/{supplier}/editar', [\App\Http\Controllers\SupplierController::class, 'edit'])->name('suppliers.edit');
            Route::put('/proveedores/{supplier}', [\App\Http\Controllers\SupplierController::class, 'update'])->name('suppliers.update');
            Route::post('/proveedores/{supplier}/evaluaciones', [\App\Http\Controllers\SupplierController::class, 'storeEvaluation'])->name('suppliers.evaluations.store');
            Route::post('/proveedores/importar-evaluaciones', [\App\Http\Controllers\SupplierController::class, 'importEvaluations'])->name('suppliers.import-evaluations');
        });

        Route::middleware('module:compras,pedidos')->group(function () {
            Route::post('/requisiciones/{requisition}/cotizaciones', [\App\Http\Controllers\QuotationController::class, 'store'])->name('quotations.store');
            Route::delete('/cotizaciones/{quotation}', [\App\Http\Controllers\QuotationController::class, 'destroy'])->name('quotations.destroy');
            Route::get('/pedidos/nuevo', [\App\Http\Controllers\PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
            Route::post('/pedidos', [\App\Http\Controllers\PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
            Route::get('/pedidos/{purchaseOrder}/modificar', [\App\Http\Controllers\PurchaseOrderController::class, 'edit'])->name('purchase-orders.edit');
            Route::put('/pedidos/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderController::class, 'update'])->name('purchase-orders.update');
            Route::patch('/pedidos/{purchaseOrder}/autorizar', [\App\Http\Controllers\PurchaseOrderController::class, 'authorizeOrder'])->name('purchase-orders.authorize');
            Route::patch('/pedidos/{purchaseOrder}/cancelar', [\App\Http\Controllers\PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        });

        Route::middleware('module:compras,pagos')->group(function () {
            Route::get('/pagos/nuevo', [\App\Http\Controllers\SupplierPaymentController::class, 'create'])->name('supplier-payments.create');
            Route::post('/pagos', [\App\Http\Controllers\SupplierPaymentController::class, 'store'])->name('supplier-payments.store');
            Route::patch('/pagos/{supplierPayment}/cancelar', [\App\Http\Controllers\SupplierPaymentController::class, 'cancel'])->name('supplier-payments.cancel');
        });

        Route::middleware('module:compras,caja_chica')->group(function () {
            Route::post('/caja-chica/ingresos', [\App\Http\Controllers\PettyCashController::class, 'storeIncome'])->name('petty-cash.incomes.store');
            Route::post('/caja-chica/salidas', [\App\Http\Controllers\PettyCashController::class, 'storeExpense'])->name('petty-cash.expenses.store');
            Route::post('/caja-chica/{pettyCashFund}/entregas', [\App\Http\Controllers\PettyCashController::class, 'storeMovement'])->name('petty-cash.movements.store');
            Route::patch('/caja-chica/entregas/{pettyCashMovement}/comprobar', [\App\Http\Controllers\PettyCashController::class, 'settle'])->name('petty-cash.movements.settle');
            Route::patch('/caja-chica/{pettyCashFund}/cerrar', [\App\Http\Controllers\PettyCashController::class, 'close'])->name('petty-cash.close');
        });

        Route::middleware('module:compras')->group(function () {
            Route::get('/requisiciones/{requisition}/cotizaciones', [\App\Http\Controllers\QuotationController::class, 'index'])->name('quotations.index');
            Route::get('/cotizaciones/{quotation}/archivo', [\App\Http\Controllers\QuotationController::class, 'file'])->name('quotations.file');
            Route::get('/pagos', [\App\Http\Controllers\SupplierPaymentController::class, 'index'])->name('supplier-payments.index');
            Route::get('/por-pagar', [\App\Http\Controllers\SupplierPaymentController::class, 'payables'])->name('supplier-payments.payables');
            Route::get('/pagos/{supplierPayment}', [\App\Http\Controllers\SupplierPaymentController::class, 'show'])->name('supplier-payments.show');
            Route::get('/caja-chica', [\App\Http\Controllers\PettyCashController::class, 'index'])->name('petty-cash.index');
            Route::get('/caja-chica/fondos', [\App\Http\Controllers\PettyCashController::class, 'funds'])->name('petty-cash.funds');
            Route::get('/caja-chica/{pettyCashFund}', [\App\Http\Controllers\PettyCashController::class, 'show'])->name('petty-cash.show');
            Route::get('/proveedores', [\App\Http\Controllers\SupplierController::class, 'index'])->name('suppliers.index');
            Route::get('/proveedores/{supplier}/evaluaciones', [\App\Http\Controllers\SupplierController::class, 'evaluations'])->name('suppliers.evaluations');
            Route::get('/pedidos', [\App\Http\Controllers\PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
            Route::get('/pedidos/{purchaseOrder}', [\App\Http\Controllers\PurchaseOrderController::class, 'show'])->name('purchase-orders.show');
            Route::get('/pedidos/{purchaseOrder}/imprimir', [\App\Http\Controllers\PurchaseOrderController::class, 'print'])->name('purchase-orders.print');
        });

        Route::middleware('module:almacen,requisiciones')->group(function () {
            Route::patch('/requisiciones/materiales/{requisitionItem}/checks', [RequisitionController::class, 'updateItemChecks'])->name('requisitions.items.checks');
        });
    });
});
