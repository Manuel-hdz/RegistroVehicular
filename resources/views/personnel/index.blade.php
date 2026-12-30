@extends('layouts.app')

@section('content')
@push('head')
<style>
    .pf-head { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .pf-head h2 { margin:0; }
    .pf-head p { margin:4px 0 0; color:#6b7280; }
    .pf-counts { display:flex; gap:8px; flex-wrap:wrap; margin-top:10px; }
    .pf-count { border:1px solid #e5e7eb; border-radius:999px; padding:4px 12px; font-size:13px; color:#374151; background:#fff; }
    .pf-count strong { color:#111827; }
    .pf-toolbar { display:grid; grid-template-columns:140px minmax(0, 1fr) minmax(0, 1fr); gap:12px; align-items:end; }
    .pf-toolbar .wide { grid-column:1 / -1; }
    .pf-toolbar label { margin-bottom:4px; }

    .pf-hero { display:grid; grid-template-columns:132px minmax(0, 1fr) auto; gap:20px; align-items:center; }
    .pf-photo, .pf-photo-empty { width:132px; height:160px; border-radius:14px; object-fit:cover; border:1px solid #e5e7eb; background:#f8fafc; }
    .pf-photo-empty { display:flex; align-items:center; justify-content:center; color:#94a3b8; font-size:48px; border-style:dashed; }
    .pf-photo-button { padding:0; border:none; background:none; cursor:zoom-in; display:block; }
    .pf-name { margin:0; font-size:1.5rem; line-height:1.2; }
    .pf-role { margin:4px 0 0; color:#4b5563; font-size:15px; }
    .pf-tags { display:flex; flex-wrap:wrap; gap:8px; margin-top:12px; }
    .pf-tag { display:inline-flex; align-items:center; gap:6px; border-radius:999px; padding:4px 12px; font-size:13px; font-weight:600; background:#f1f5f9; color:#334155; }
    .pf-tag.ok { background:#e8f8ef; color:#166534; }
    .pf-tag.off { background:#feeff0; color:#b91c1c; }
    .pf-actions { display:flex; flex-direction:column; gap:8px; min-width:170px; }
    .pf-actions .btn { white-space:nowrap; }

    .pf-stats { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:12px; margin-top:18px; }
    .pf-stat { border:1px solid #e5e7eb; border-radius:12px; padding:10px 14px; background:#fafafa; }
    .pf-stat small { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:#6b7280; font-weight:700; }
    .pf-stat strong { display:block; margin-top:2px; font-size:18px; color:#111827; }

    .pf-grid { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; }
    .pf-section h3 { margin:0 0 12px; font-size:1.05rem; display:flex; align-items:center; gap:8px; }
    .pf-section h3 i { color:#15803d; }
    .pf-fields { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:12px 18px; margin:0; }
    .pf-fields div { min-width:0; }
    .pf-fields dt { font-size:12px; color:#6b7280; font-weight:500; }
    .pf-fields dd { margin:2px 0 0; font-weight:600; color:#111827; overflow-wrap:anywhere; }
    .pf-fields dd.empty { color:#9ca3af; font-weight:400; }
    .pf-fields .wide { grid-column:1 / -1; }
    .pf-missing { margin-top:14px; font-size:13px; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:8px 12px; }
    .pf-missing ul { columns:3 180px; margin:8px 0 0; padding-left:20px; }
    .pf-fold > summary { cursor:pointer; list-style:none; }
    .pf-fold > summary::-webkit-details-marker { display:none; }
    .pf-fold:not([open]) > summary h3 { margin-bottom:0; }
    .pf-fold > summary .chev { display:inline-block; font-size:.75rem; transition:transform .15s ease; }
    .pf-fold[open] > summary .chev { transform:rotate(90deg); }
    .pf-note { margin:10px 0 0; font-size:12px; color:#6b7280; }
    .pf-danger summary { cursor:pointer; color:#6b7280; font-size:14px; }
    .pf-danger form { display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-top:12px; }
    .pf-danger label { margin-bottom:4px; }

    .personnel-image-lightbox { position:fixed; inset:0; display:none; align-items:center; justify-content:center; padding:18px; background:rgba(15,23,42,.74); backdrop-filter:blur(4px); z-index:2300; }
    .personnel-image-lightbox[aria-hidden="false"] { display:flex; }
    .personnel-image-lightbox img { max-width:min(100%, 1000px); max-height:86vh; border-radius:16px; box-shadow:0 24px 60px rgba(0,0,0,.35); background:#fff; }
    .personnel-image-lightbox button { position:absolute; top:18px; right:18px; border:none; background:rgba(255,255,255,.14); color:#fff; width:44px; height:44px; border-radius:999px; font-size:28px; line-height:1; cursor:pointer; }

    @media (max-width: 992px) {
        .pf-hero { grid-template-columns:110px minmax(0, 1fr); }
        .pf-photo, .pf-photo-empty { width:110px; height:134px; }
        .pf-actions { grid-column:1 / -1; flex-direction:row; flex-wrap:wrap; min-width:0; }
        .pf-stats { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        .pf-grid { grid-template-columns:1fr; }
    }
    @media (max-width: 576px) {
        .pf-toolbar { grid-template-columns:1fr; }
        .pf-hero { grid-template-columns:1fr; justify-items:start; }
        .pf-fields { grid-template-columns:1fr; }
    }
</style>
@endpush

@php
    $p = $selectedPersonnel;
    $docsByType = $p?->documents->toBase()->groupBy('type');
    $docsNotApplicable = $p?->documents_not_applicable ?? [];
    $docsComplete = collect(\App\Models\PersonnelDocument::TYPES)->keys()->reject(fn ($t) => $t === 'otros')
        ->filter(fn ($t) => $docsByType?->has($t) || in_array($t, $docsNotApplicable, true))->count();
    // Lo devuelto al almacén por completo ya no cuenta como entregado.
    $eppLines = ($p?->warehouseExits ?? collect())->filter(fn ($exit) => $exit->quantity - $exit->returns_sum_quantity > 0);
    $date = fn ($value) => $value ? $value->format('d/m/Y') : null;
    $field = function (string $label, $value, bool $wide = false) {
        $html = '<div'.($wide ? ' class="wide"' : '').'><dt>'.e($label).'</dt>';
        $html .= filled($value) ? '<dd>'.e($value).'</dd>' : '<dd class="empty">Sin capturar</dd>';

        return $html.'</div>';
    };
@endphp

<div class="card">
    <div class="pf-head">
        <div>
            <h2>Personal</h2>
            <p>Expediente de cada colaborador: datos, beneficiarios e historial de altas, bajas y puestos.</p>
        </div>
        @if($canEditPersonnel)
            <a class="btn btn-primary" href="{{ route('personnel.create') }}"><i class="bi bi-person-plus"></i> Nuevo colaborador</a>
        @endif
    </div>

    @if($licenseAlerts['overdue'] || $licenseAlerts['upcoming'])
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert" style="margin-top:16px;">
            <i class="bi bi-person-vcard"></i>
            <span>Hay <strong>{{ $licenseAlerts['upcoming'] }}</strong> {{ $licenseAlerts['upcoming'] === 1 ? 'licencia de conducir próxima a vencer' : 'licencias de conducir próximas a vencer' }} (30 días) y <strong>{{ $licenseAlerts['overdue'] }}</strong> {{ $licenseAlerts['overdue'] === 1 ? 'vencida' : 'vencidas' }}.</span>
            @if(auth()->user()->canAccessSection('conductores'))<a class="ms-auto" href="{{ route('drivers.index', ['licencia' => 'alerta']) }}">Ver conductores</a>@endif
        </div>
    @endif

    @if($licenseAlerts['missing'])
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert" style="margin-top:16px;">
            <i class="bi bi-exclamation-triangle"></i>
            <span><strong>Falta registrar la licencia</strong> de <strong>{{ $licenseAlerts['missing'] }}</strong> {{ $licenseAlerts['missing'] === 1 ? 'conductor' : 'conductores' }} con alta provisional.</span>
            @if(auth()->user()->canAccessSection('conductores'))<a class="ms-auto" href="{{ route('drivers.index', ['licencia' => 'falta']) }}">Ver conductores</a>@endif
        </div>
    @endif

    <form method="GET" action="{{ route('personnel.index') }}" class="pf-toolbar" style="margin-top:16px;">
        <div>
            <label>Mostrar</label>
            <select name="estado" onchange="this.form.personnel_id.value=''; this.form.submit()">
                <option value="activos" @selected($status === 'activos')>Activos</option>
                <option value="bajas" @selected($status === 'bajas')>Bajas</option>
                <option value="todos" @selected($status === 'todos')>Todos</option>
            </select>
        </div>
        @foreach(['centro' => 'Centro de costos', 'departamento' => 'Departamento'] as $key => $label)
            <div>
                <label for="filter-{{ $key }}">{{ $label }}</label>
                <select id="filter-{{ $key }}" name="{{ $key }}" onchange="this.form.personnel_id.value=''; this.form.submit()">
                    <option value="">Todos</option>
                    @foreach($filterOptions[$key] as $option)
                        <option value="{{ $option }}" @selected($filters[$key]['value'] === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="wide">
            <label>Buscar colaborador</label>
            <select id="personnelSelect" class="searchable-select" name="personnel_id" data-placeholder="Nombre, número, puesto, departamento, centro de costos, CURP o RFC…" onchange="this.form.submit()">
                @foreach($personnelList as $person)
                    <option value="{{ $person->id }}" data-search="{{ implode(' ', array_filter([$person->employee_number, $person->full_name, $person->position, $person->department, $person->cost_control_name, $person->curp, $person->rfc, $person->nss])) }}" @selected((int) $selectedPersonnelId === (int) $person->id)>
                        {{ $person->employee_number }} - {{ $person->full_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </form>
    <div class="pf-counts">
        <span class="pf-count">Mostrando <strong>{{ number_format($personnelList->count()) }}</strong> {{ $status === 'bajas' ? 'bajas' : ($status === 'todos' ? 'registros' : 'activos') }}</span>
        @if($filtered)<a class="pf-count" href="{{ route('personnel.index', ['estado' => $status]) }}"><i class="bi bi-x"></i> Quitar filtros</a>@endif
    </div>
</div>

@if(! $p)
    <div class="card"><p style="margin:0; color:#6b7280;">No hay personal para mostrar con este filtro.</p></div>
@else
    <div class="card">
        <div class="pf-hero">
            @if($p->photo_url)
                <button class="pf-photo-button" type="button" data-personnel-lightbox-open="{{ $p->photo_url }}" title="Ver foto">
                    <img class="pf-photo" src="{{ $p->photo_url }}" alt="Foto de {{ $p->full_name }}">
                </button>
            @else
                <div class="pf-photo-empty"><i class="bi bi-person"></i></div>
            @endif

            <div style="min-width:0;">
                <h2 class="pf-name">{{ $p->full_name }}</h2>
                <p class="pf-role">{{ collect([$p->position, $p->department])->filter()->implode(' · ') ?: 'Sin puesto asignado' }}</p>
                <div class="pf-tags">
                    <span class="pf-tag {{ $p->active ? 'ok' : 'off' }}"><i class="bi {{ $p->active ? 'bi-check-circle' : 'bi-x-circle' }}"></i> {{ $p->active ? 'Activo' : 'Baja' }}{{ ! $p->active && $p->terminated_at ? ' desde '.$p->terminated_at->format('d/m/Y') : '' }}</span>
                    <span class="pf-tag"><i class="bi bi-hash"></i> Empleado {{ $p->employee_number }}</span>
                    @if($p->cost_control_name)<span class="pf-tag"><i class="bi bi-diagram-3"></i> {{ $p->cost_control_name }}</span>@endif
                    @if($p->food_allowance)<span class="pf-tag"><i class="bi bi-cup-hot"></i> Derecho a alimentos</span>@endif
                </div>
            </div>

            <div class="pf-actions">
                @if($canEditPersonnel)
                    <a class="btn btn-primary btn-sm" href="{{ route('personnel.edit', $p) }}"><i class="bi bi-pencil"></i> Editar</a>
                @endif
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('cardex.index', ['personnel_id' => $p->id, 'quick_code' => 'A']) }}"><i class="bi bi-calendar-check"></i> Cardex</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('personnel.file-sheet', $p) }}" target="_blank"><i class="bi bi-printer"></i> Imprimir expediente</a>
            </div>
        </div>

        <div class="pf-stats">
            <div class="pf-stat"><small>Ingreso</small><strong>{{ $date($p->hire_date) ?? '—' }}</strong></div>
            <div class="pf-stat"><small>Antigüedad</small><strong>{{ $p->seniority_label }}</strong></div>
            <div class="pf-stat"><small>Vacaciones pendientes</small><strong>{{ (int) ($p->pending_vacation_days ?? 0) }} días</strong></div>
            <div class="pf-stat"><small>Jornada</small><strong>{{ $p->workday_hours ? $p->workday_hours.' horas' : '—' }}</strong></div>
        </div>

        @if(count($emptyFields) > 0)
            <details class="pf-missing pf-fold">
                <summary><i class="bi bi-exclamation-circle"></i> Falta capturar {{ count($emptyFields) }} {{ count($emptyFields) === 1 ? 'dato' : 'datos' }} <i class="bi bi-chevron-right chev" aria-hidden="true"></i></summary>
                <ul>
                    @foreach($emptyFields as $emptyField)
                        <li>{{ $emptyField }}</li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>

    <div class="pf-grid">
        <div class="card pf-section" style="margin:0;">
            <h3><i class="bi bi-briefcase"></i> Datos laborales</h3>
            <dl class="pf-fields">
                {!! $field('Puesto', $p->position) !!}
                {!! $field('Departamento', $p->department) !!}
                {!! $field('Centro de costos', $p->cost_control_name) !!}
                {!! $field('Fecha de ingreso', $date($p->hire_date)) !!}
                {!! $field('Fecha de inducción', $date($p->induction_date)) !!}
                {!! $field('Contrato', $p->contract_type ? $p->contract_type.($p->contract_ends_on ? ' · vence '.$p->contract_ends_on->format('d/m/Y') : '') : null) !!}
                {!! $field('Último examen médico', $lastMedicalExamOn ? \Carbon\Carbon::parse($lastMedicalExamOn)->format('d/m/Y') : null) !!}
                @if($canSeeSalary)
                    {!! $field('Sueldo diario', $p->daily_salary !== null ? '$'.number_format((float) $p->daily_salary, 2) : null) !!}
                @endif
                {!! $field('NSS', $p->nss) !!}
                {!! $field('Número de cuenta', $p->account_number) !!}
                {!! $field('Tipo de cuenta', $p->account_type) !!}
            </dl>
        </div>

        <div class="card pf-section" style="margin:0;">
            <h3><i class="bi bi-person-vcard"></i> Datos personales</h3>
            <dl class="pf-fields">
                {!! $field('CURP', $p->curp) !!}
                {!! $field('RFC', $p->rfc) !!}
                {!! $field('Fecha de nacimiento', $date($p->birth_date)) !!}
                {!! $field('Sexo', $p->sex) !!}
                {!! $field('Estado civil', $p->marital_status) !!}
                {!! $field('Tipo de sangre', $p->blood_type) !!}
                {!! $field('Lugar de nacimiento', collect([$p->birthplace, $p->nationality])->filter()->implode(' · ')) !!}
                {!! $field('Dependientes económicos', $p->dependents) !!}
                {!! $field('Escolaridad', collect([$p->education_level, $p->career, $p->education_document])->filter()->implode(' · ')) !!}
                {!! $field('Discapacidad', $p->disability ?: 'Ninguna') !!}
            </dl>
        </div>

        <div class="card pf-section" style="margin:0;">
            <h3><i class="bi bi-telephone"></i> Contacto</h3>
            <dl class="pf-fields">
                {!! $field('Teléfono', $p->phone) !!}
                {!! $field('Correo', $p->email) !!}
                {!! $field('Domicilio', $p->address, true) !!}
                {!! $field('Contacto de emergencia', $p->emergency_contact_name) !!}
                {!! $field('Teléfono de emergencia', $p->emergency_contact_phone) !!}
                @php($driver = $p->drivers->firstWhere('active', true))
                @if($driver)
                    <div><dt>Licencia de conducir</dt><dd>Tipo {{ $driver->license }} · vence {{ $driver->license_expires_at?->format('d/m/Y') ?? 'sin fecha' }}
                        @if(in_array($driver->licenseStatus(), ['vencida', 'proxima'], true))<span class="pill {{ $driver->licenseStatus() === 'vencida' ? 'pill-danger' : 'pill-warn' }}">{{ $driver->licenseStatus() === 'vencida' ? 'Vencida' : 'Por vencer' }}</span>@endif</dd></div>
                @endif
            </dl>
            @if($p->notes)
                <dl class="pf-fields" style="margin-top:12px;">{!! $field('Observaciones', $p->notes, true) !!}</dl>
            @endif
        </div>

        <div class="card pf-section" style="margin:0;">
            <h3><i class="bi bi-people"></i> Beneficiarios</h3>
            @if($p->beneficiaries->isEmpty())
                <p style="margin:0; color:#6b7280;">Sin beneficiarios registrados.</p>
            @else
                <table class="table table-sm align-middle" style="width:100%; margin:0;">
                    <thead><tr><th>Nombre</th><th>Parentesco</th><th style="text-align:right;">Edad</th><th style="text-align:right;">%</th>@if($canEditPersonnel)<th></th>@endif</tr></thead>
                    <tbody>
                        @foreach($p->beneficiaries as $beneficiary)
                            <tr>
                                <td>{{ $beneficiary->name }}</td>
                                <td>{{ $beneficiary->relationship ?: '—' }}</td>
                                <td style="text-align:right;">{{ $beneficiary->age ?? '—' }}</td>
                                <td style="text-align:right;">{{ $beneficiary->percentage !== null ? rtrim(rtrim(number_format((float) $beneficiary->percentage, 2), '0'), '.') : '—' }}</td>
                                @if($canEditPersonnel)
                                    <td style="text-align:right;">
                                        <form method="POST" action="{{ route('personnel.beneficiaries.destroy', [$p, $beneficiary]) }}" onsubmit="return confirm('¿Eliminar a este beneficiario?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if($canEditPersonnel)
                <details style="margin-top:12px;">
                    <summary style="cursor:pointer; color:#15803d; font-weight:600;"><i class="bi bi-plus-lg"></i> Agregar beneficiario</summary>
                    <form method="POST" action="{{ route('personnel.beneficiaries.store', $p) }}" class="grid grid-2" style="margin-top:10px;">
                        @csrf
                        <div style="grid-column:1/-1;"><label>Nombre *</label><input name="name" required maxlength="150"></div>
                        <div><label>Parentesco</label><input name="relationship" maxlength="60"></div>
                        <div><label>Edad</label><input type="number" name="age" min="0" max="120"></div>
                        <div><label>Porcentaje</label><input type="number" name="percentage" min="0" max="100" step="0.01"></div>
                        <div style="display:flex; align-items:flex-end;"><button class="btn btn-outline-primary" type="submit">Guardar</button></div>
                    </form>
                </details>
            @endif
        </div>
    </div>

    <div class="card pf-section">
        <details class="pf-fold" @if(session('documents_open') || $errors->hasAny(['type', 'files', 'files.*'])) open @endif>
            <summary><h3><i class="bi bi-folder2-open"></i> Documentos del expediente ({{ $docsComplete }} de {{ count(\App\Models\PersonnelDocument::TYPES) - 1 }}) <i class="bi bi-chevron-right chev" aria-hidden="true"></i></h3></summary>
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%; margin:0;">
                    <tbody>
                        @foreach(\App\Models\PersonnelDocument::TYPES as $type => $label)
                            <tr>
                                <td style="width:28px;">
                                    @if($docsByType->has($type))<i class="bi bi-check-circle-fill text-success" title="Entregado"></i>@elseif(in_array($type, $docsNotApplicable, true))<i class="bi bi-dash-circle text-secondary" title="No aplica"></i>@else<i class="bi bi-circle text-secondary" title="Pendiente"></i>@endif
                                </td>
                                <td style="white-space:nowrap;">{{ $loop->iteration }}. {{ $label }}</td>
                                <td>
                                    @if(in_array($type, $docsNotApplicable, true))<span class="badge text-bg-light">N/A</span>@endif
                                    @foreach($docsByType->get($type, []) as $document)
                                        <span style="display:inline-flex; align-items:center; gap:4px; margin-right:12px;">
                                            <a href="{{ route('personnel.documents.show', [$p, $document]) }}" target="_blank" title="Subido el {{ $document->created_at->format('d/m/Y') }}{{ $document->user ? ' por ' . $document->user->name : '' }}"><i class="bi bi-file-earmark"></i> {{ \Illuminate\Support\Str::limit($document->original_name, 40) }}</a>
                                            @if($canEditPersonnel)
                                                <form method="POST" action="{{ route('personnel.documents.destroy', [$p, $document]) }}" style="display:inline;" onsubmit="return confirm('¿Eliminar este documento?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Eliminar"><i class="bi bi-x-lg"></i></button>
                                                </form>
                                            @endif
                                        </span>
                                    @endforeach
                                </td>
                                <td style="text-align:right; white-space:nowrap;">
                                    @if($canEditPersonnel && $type !== 'otros' && ! $docsByType->has($type))
                                        <form method="POST" action="{{ route('personnel.documents.not-applicable', [$p, $type]) }}" style="display:inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-sm btn-link p-0" type="submit">{{ in_array($type, $docsNotApplicable, true) ? 'Quitar N/A' : 'No aplica' }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($canEditPersonnel)
                <form method="POST" action="{{ route('personnel.documents.store', $p) }}" enctype="multipart/form-data" class="grid grid-2" style="margin-top:12px;">
                    @csrf
                    <div>
                        <label>Documento</label>
                        <select name="type" required>
                            @foreach(\App\Models\PersonnelDocument::TYPES as $type => $label)
                                <option value="{{ $type }}" @selected(old('type') === $type)>{{ $loop->iteration }}. {{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div><label>Archivo (PDF, JPG o PNG, máx. {{ round(\App\Models\PersonnelDocument::maxKilobytes() / 1024, 1) }} MB)</label><input type="file" name="files[]" accept=".pdf,.jpg,.jpeg,.png" multiple required></div>
                    <div><button class="btn btn-outline-primary" type="submit"><i class="bi bi-upload"></i> Subir</button></div>
                </form>
            @endif
        </details>
    </div>

    <div class="card pf-section">
        <h3><i class="bi bi-shield-check"></i> EPP y equipo asignado</h3>
        @if($canDeliverEpp)
            <p><a class="btn btn-sm btn-outline-primary" href="{{ route('warehouse.epp.create', ['personnel_id' => $p->id]) }}"><i class="bi bi-box-arrow-right"></i> Entregar EPP desde almacén</a></p>
        @endif
        <h4 style="font-size:.95rem; margin:8px 0;">Entregado por almacén</h4>
        @if($eppLines->isEmpty())
            <p style="color:#6b7280;">Sin entregas registradas a su nombre.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead><tr><th>Fecha</th><th>Material</th><th>Cantidad</th><th>Vale</th><th>Hace</th></tr></thead>
                    <tbody>
                        @foreach($eppLines as $exit)
                            <tr>
                                <td>{{ $date($exit->exit_date) }}</td>
                                <td>{{ $exit->part?->name }} @if($exit->part?->isSafetyEquipment())<span class="badge text-bg-success">EPP</span>@endif</td>
                                <td>{{ rtrim(rtrim(number_format($exit->quantity - $exit->returns_sum_quantity, 2), '0'), '.') }} {{ $exit->part?->unit }}</td>
                                <td>@if($exit->exit_folio && auth()->user()->canAccessSection('almacen'))<a href="{{ route('warehouse.exits.voucher', $exit->exit_folio) }}" target="_blank">{{ $exit->exit_folio }}</a>@else{{ $exit->exit_folio ?? $exit->voucher_number }}@endif</td>
                                <td>{{ $exit->exit_date?->diffForHumans(null, true) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <h4 style="font-size:.95rem; margin:8px 0;">Resguardos de sistemas</h4>
        @if($custodies->isEmpty())
            <p style="color:#6b7280; margin:0;">Sin equipo en resguardo.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm" style="margin:0;">
                    <thead><tr><th>Folio</th><th>Equipo</th><th>Serie</th><th>Desde</th><th>Firma</th></tr></thead>
                    <tbody>
                        @foreach($custodies as $custody)
                            <tr>
                                <td>{{ $custody->folio() }}</td>
                                <td>{{ \App\Models\EquipmentCustody::TYPE_SINGULAR[$custody->equipment_type] ?? $custody->equipment_type }} · {{ $custody->brand }} {{ $custody->model }}</td>
                                <td>{{ $custody->serial_number }}</td>
                                <td>{{ $date($custody->assigned_at) }}</td>
                                <td>{{ $custody->signed_at ? 'Firmado' : 'Pendiente' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="card pf-section">
        <h3><i class="bi bi-clock-history"></i> Historial de altas, bajas y puestos</h3>
        @if($p->movements->isEmpty())
            <p style="margin:0; color:#6b7280;">Sin movimientos registrados.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%; margin:0;">
                    <thead><tr><th>Fecha</th><th>Movimiento</th><th>Departamento</th><th>Puesto</th><th>Observaciones</th><th>Registró</th></tr></thead>
                    <tbody>
                        @foreach($p->movements as $movement)
                            <tr>
                                <td style="white-space:nowrap;">{{ $movement->moved_on->format('d/m/Y') }}</td>
                                <td><span class="badge {{ match ($movement->type) { 'baja' => 'text-bg-danger', 'cambio_puesto' => 'text-bg-info', default => 'text-bg-success' } }}">{{ $movement->type_label }}</span></td>
                                <td>{{ $movement->department ?: '—' }}</td>
                                <td>{{ $movement->position ?: '—' }}</td>
                                <td>{{ $movement->notes }}</td>
                                <td>{{ $movement->source === 'sisad' ? 'SISAD' : ($movement->user?->name ?? 'Sistema') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($p->sisad_synced_at)
            <p class="pf-note">Datos actualizados desde SISAD el {{ $p->sisad_synced_at->format('d/m/Y H:i') }}.</p>
        @endif
    </div>

    <div class="pf-grid">
        <div class="card pf-section" style="margin:0;">
            <h3><i class="bi bi-mortarboard"></i> Capacitaciones ({{ $p->trainings->count() }})</h3>
            @if($p->trainings->isEmpty())
                <p style="margin:0; color:#6b7280;">Sin capacitaciones registradas.</p>
            @else
                <div style="max-height:320px; overflow:auto;">
                    <table class="table table-sm align-middle" style="width:100%; margin:0;">
                        <thead><tr><th>Fecha</th><th>Curso</th><th style="text-align:right;">Horas</th><th></th></tr></thead>
                        <tbody>
                            @foreach($p->trainings as $training)
                                <tr>
                                    <td style="white-space:nowrap;">{{ $training->starts_on?->format('d/m/Y') ?? '—' }}</td>
                                    <td><a href="{{ route('trainings.show', $training) }}">{{ $training->name }}</a></td>
                                    <td style="text-align:right;">{{ $training->hours !== null ? rtrim(rtrim($training->hours, '0'), '.') : '—' }}</td>
                                    <td style="text-align:right;"><a href="{{ route('trainings.dc3', [$training, 'personnel_id' => $p->id]) }}" target="_blank" title="Constancia DC-3"><i class="bi bi-printer"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card pf-section" style="margin:0;">
            <h3><i class="bi bi-award"></i> Nombramientos</h3>
            @if($p->appointments->isEmpty())
                <p style="margin:0; color:#6b7280;">Sin nombramientos registrados.</p>
            @else
                <table class="table table-sm align-middle" style="width:100%; margin:0;">
                    <thead><tr><th>Fecha</th><th>Puesto</th><th>Área</th><th></th></tr></thead>
                    <tbody>
                        @foreach($p->appointments as $appointment)
                            <tr>
                                <td style="white-space:nowrap;">{{ $appointment->appointed_on->format('d/m/Y') }}</td>
                                <td>{{ $appointment->position }}</td>
                                <td>{{ $appointment->area ?: '—' }}</td>
                                <td style="text-align:right; white-space:nowrap;">
                                    <a href="{{ route('personnel.appointments.letter', [$p, $appointment]) }}" target="_blank" title="Imprimir carta"><i class="bi bi-printer"></i></a>
                                    @if($canEditPersonnel)
                                        <form method="POST" action="{{ route('personnel.appointments.destroy', [$p, $appointment]) }}" style="display:inline;" onsubmit="return confirm('¿Eliminar este nombramiento?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-link text-danger p-0 ms-2" type="submit" title="Eliminar"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if($canEditPersonnel)
                <details style="margin-top:12px;">
                    <summary style="cursor:pointer; color:#15803d; font-weight:600;"><i class="bi bi-plus-lg"></i> Nuevo nombramiento</summary>
                    <form method="POST" action="{{ route('personnel.appointments.store', $p) }}" class="grid grid-2" style="margin-top:10px;">
                        @csrf
                        <div><label>Fecha *</label><input type="date" name="appointed_on" value="{{ now()->format('Y-m-d') }}" required></div>
                        <div><label>Área</label><input name="area" value="{{ $p->department }}" maxlength="120"></div>
                        <div style="grid-column:1/-1;"><label>Puesto *</label><input name="position" value="{{ $p->position }}" required maxlength="120"></div>
                        <div style="grid-column:1/-1;"><label>Objetivo del puesto</label><textarea name="objective" rows="3" maxlength="2000"></textarea></div>
                        <div><button class="btn btn-outline-primary" type="submit">Guardar</button></div>
                    </form>
                </details>
            @endif
        </div>
    </div>

    @if($canEditPersonnel || auth()->user()?->canDeleteAnyRecord())
        <div class="card pf-danger">
            <details>
                <summary><i class="bi bi-gear"></i> {{ $p->active ? 'Dar de baja' : 'Reactivar' }}{{ auth()->user()?->canDeleteAnyRecord() ? ' o eliminar' : '' }}</summary>
                @if($canEditPersonnel)
                    @if($p->active)
                        <form method="POST" action="{{ route('personnel.deactivate', $p) }}" onsubmit="return confirm('¿Dar de baja a {{ $p->full_name }}?');">
                            @csrf
                            @method('PATCH')
                            <div><label>Fecha de baja</label><input type="date" name="terminated_at" value="{{ now()->format('Y-m-d') }}" required></div>
                            <div style="flex:1; min-width:220px;"><label>Motivo</label><input name="reason" maxlength="500" placeholder="Renuncia, término de contrato…"></div>
                            <button class="btn btn-outline-danger" type="submit">Dar de baja</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('personnel.reactivate', $p) }}" onsubmit="return confirm('¿Reactivar a {{ $p->full_name }}?');">
                            @csrf
                            @method('PATCH')
                            <div><label>Fecha de reingreso</label><input type="date" name="rehire_date" value="{{ old('rehire_date', now()->format('Y-m-d')) }}" required></div>
                            <button class="btn btn-outline-success" type="submit">Reactivar</button>
                        </form>
                    @endif
                @endif
                @if(auth()->user()?->canDeleteAnyRecord())
                    <form method="POST" action="{{ route('personnel.destroy', $p) }}" onsubmit="return confirm('¿Eliminar permanentemente este registro de personal y todo lo relacionado? No se puede deshacer.');">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-link text-danger" type="submit" style="padding-left:0;">Eliminar el registro permanentemente</button>
                    </form>
                @endif
            </details>
        </div>
    @endif
@endif

<div class="personnel-image-lightbox" aria-hidden="true" id="personnelImageLightbox">
    <button type="button" aria-label="Cerrar" id="personnelImageLightboxClose">&times;</button>
    <img src="" alt="Fotografía ampliada" id="personnelImageLightboxImage">
</div>
@endsection

@push('scripts')
<script>
    (function () {
        function makeSearchable(select) {
            if (!select) return;

            const wrapper = document.createElement('div');
            wrapper.style.position = 'relative';
            wrapper.className = 'searchable-wrapper';

            const input = document.createElement('input');
            input.type = 'text';
            input.placeholder = select.dataset.placeholder || 'Buscar personal...';
            input.className = 'searchable-input';
            input.autocomplete = 'off';

            const list = document.createElement('ul');
            list.className = 'searchable-list';
            list.style.position = 'fixed';
            list.style.zIndex = '3200';
            list.style.maxHeight = '160px';
            document.body.appendChild(list);
            list.style.overflowY = 'auto';
            list.style.margin = '4px 0 0';
            list.style.padding = '0';
            list.style.listStyle = 'none';
            list.style.background = '#fff';
            list.style.border = '1px solid #ccc';
            list.style.boxShadow = '0 2px 6px rgba(0,0,0,.1)';
            list.hidden = true;

            const originalOptions = Array.from(select.options);
            let filteredOptions = [];

            function applyOption(opt) {
                if (!opt) return;
                select.value = opt.value;
                input.value = opt.textContent.trim();
                list.hidden = true;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function render(filter) {
                const rect = input.getBoundingClientRect();
                list.style.left = rect.left + 'px';
                list.style.top = rect.bottom + 'px';
                list.style.width = rect.width + 'px';

                list.innerHTML = '';
                const normalize = value => (value || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
                const term = normalize(filter);
                filteredOptions = originalOptions.filter(function (opt) {
                    if (!opt.value) return;
                    const text = opt.textContent;
                    return !term || text.toLowerCase().includes(term);
                });

                filteredOptions.forEach(function (opt) {
                    const text = opt.textContent;
                    const li = document.createElement('li');
                    li.textContent = text;
                    li.dataset.value = opt.value;
                    li.style.padding = '6px 8px';
                    li.style.cursor = 'pointer';
                    li.style.borderBottom = '1px solid #eef2f7';
                    li.style.background = '#fff';
                    li.addEventListener('mouseenter', function () {
                        li.style.background = '#eef6f1';
                    });
                    li.addEventListener('mouseleave', function () {
                        li.style.background = '#fff';
                    });
                    li.addEventListener('mousedown', function (event) {
                        event.preventDefault();
                        applyOption(opt);
                    });
                    list.appendChild(li);
                });
                const lastItem = list.lastElementChild;
                if (lastItem) {
                    lastItem.style.borderBottom = 'none';
                }
                list.hidden = filteredOptions.length === 0;
            }

            input.addEventListener('focus', function () {
                input.select();
                render(input.value);
            });

            input.addEventListener('input', function () {
                render(this.value);
            });

            input.addEventListener('click', function () {
                render(this.value);
            });

            input.addEventListener('keydown', function (event) {
                if (event.key !== 'Enter') return;
                event.preventDefault();
                if (filteredOptions.length > 0) {
                    applyOption(filteredOptions[0]);
                }
            });

            document.addEventListener('click', function (event) {
                if (!wrapper.contains(event.target)) {
                    list.hidden = true;
                }
            });

            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(input);
            document.body.appendChild(list);
            select.style.display = 'none';

            const selectedOpt = select.selectedOptions[0];
            if (selectedOpt) {
                input.value = selectedOpt.textContent.trim();
            }
        }

        document.querySelectorAll('.searchable-select').forEach(makeSearchable);
    })();

    (function () {
        const lightbox = document.getElementById('personnelImageLightbox');
        const lightboxImage = document.getElementById('personnelImageLightboxImage');
        const closeButton = document.getElementById('personnelImageLightboxClose');

        function closeLightbox() {
            if (!lightbox || !lightboxImage) return;
            lightbox.setAttribute('aria-hidden', 'true');
            lightboxImage.src = '';
        }

        document.querySelectorAll('[data-personnel-lightbox-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!lightbox || !lightboxImage) return;
                lightboxImage.src = button.getAttribute('data-personnel-lightbox-open') || '';
                lightbox.setAttribute('aria-hidden', 'false');
            });
        });

        if (closeButton) {
            closeButton.addEventListener('click', closeLightbox);
        }

        if (lightbox) {
            lightbox.addEventListener('click', function (event) {
                if (event.target === lightbox) {
                    closeLightbox();
                }
            });
        }

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeLightbox();
            }
        });
    })();
</script>
@endpush
