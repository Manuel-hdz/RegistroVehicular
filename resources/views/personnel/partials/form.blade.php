@php
    $person = $personnel ?? null;
    $value = fn (string $field) => old($field, $person?->{$field});
    $dateValue = fn (string $field) => old($field, $person?->{$field}?->format('Y-m-d'));
    $options = [
        'marital_status' => ['Soltero(a)', 'Casado(a)', 'Union libre', 'Divorciado(a)', 'Viudo(a)', 'Otro'],
        'sex' => ['Masculino', 'Femenino', 'Otro', 'Prefiero no decir'],
        'account_type' => ['Nomina', 'Ahorro', 'Cheques', 'Tarjeta', 'Otra'],
        'blood_type' => ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'],
        'education_level' => ['Primaria', 'Secundaria', 'Bachillerato', 'Carrera técnica', 'Licenciatura', 'Especialidad', 'Maestría', 'Doctorado'],
    ];
@endphp

@once
    @push('head')
        <style>
            .pf-form-section { border-top:1px solid #e5e7eb; padding-top:18px; margin-top:18px; }
            .pf-form-section:first-of-type { border-top:none; padding-top:0; margin-top:6px; }
            .pf-form-section h3 { margin:0 0 12px; font-size:1.05rem; display:flex; align-items:center; gap:8px; }
            .pf-form-section h3 i { color:#15803d; }
            .pf-form-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px 16px; }
            .pf-form-grid .wide { grid-column:1 / -1; }
            .pf-form-grid .span-2 { grid-column:span 2; }
            .pf-check { display:flex; gap:8px; align-items:center; margin:0; font-weight:600; text-transform:none; letter-spacing:0; }
            .pf-check input { width:auto; }
            .pf-form-photo { display:grid; grid-template-columns:240px 1fr; gap:16px; align-items:start; }
            .pf-form-actions { display:flex; justify-content:flex-end; gap:10px; margin-top:20px; flex-wrap:wrap; }
            @media (max-width: 992px) { .pf-form-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
            @media (max-width: 576px) {
                .pf-form-grid, .pf-form-photo { grid-template-columns:1fr; }
                .pf-form-grid .span-2 { grid-column:auto; }
            }
        </style>
    @endpush
@endonce

@foreach(['marital_status', 'sex', 'account_type', 'blood_type', 'education_level'] as $selectField)
    @php($current = $value($selectField))
    @if($current && ! in_array($current, $options[$selectField], true))
        @php($options[$selectField][] = $current)
    @endif
@endforeach

<section class="pf-form-section">
    <h3><i class="bi bi-person-vcard"></i> Identificación</h3>
    <div class="pf-form-grid">
        <div><label>No. de empleado *</label><input name="employee_number" value="{{ $value('employee_number') }}" required maxlength="50"></div>
        <div><label>Nombre(s) *</label><input name="first_name" value="{{ $value('first_name') }}" required maxlength="120"></div>
        <div><label>Apellido paterno *</label><input name="last_name" value="{{ $value('last_name') }}" required maxlength="120"></div>
        <div><label>Apellido materno</label><input name="middle_name" value="{{ $value('middle_name') }}" maxlength="120"></div>
        <div><label>CURP</label><input name="curp" value="{{ $value('curp') }}" maxlength="18" style="text-transform:uppercase;"></div>
        <div><label>RFC</label><input name="rfc" value="{{ $value('rfc') }}" maxlength="13" style="text-transform:uppercase;"></div>
        <div><label>NSS</label><input name="nss" value="{{ $value('nss') }}" maxlength="20"></div>
        <div><label>Fecha de nacimiento</label><input type="date" name="birth_date" value="{{ $dateValue('birth_date') }}"></div>
        <div>
            <label>Sexo</label>
            <select name="sex">
                <option value="">Selecciona una opción</option>
                @foreach($options['sex'] as $option)<option value="{{ $option }}" @selected($value('sex') === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
    </div>
</section>

<section class="pf-form-section">
    <h3><i class="bi bi-briefcase"></i> Datos laborales</h3>
    <div class="pf-form-grid">
        <div><label>Puesto</label><input name="position" value="{{ $value('position') }}" maxlength="120"></div>
        <div><label>Departamento</label><input name="department" value="{{ $value('department') }}" maxlength="120"></div>
        <div><label>Centro de costos</label><input name="cost_control_name" value="{{ $value('cost_control_name') }}" maxlength="120"></div>
        <div><label>Fecha de ingreso</label><input type="date" name="hire_date" value="{{ $dateValue('hire_date') }}"></div>
        <div><label>Fecha de inducción</label><input type="date" name="induction_date" value="{{ $dateValue('induction_date') }}"></div>
        <div>
            <label>Tipo de contrato</label>
            <select name="contract_type">
                <option value="">Selecciona una opción</option>
                @foreach(\App\Models\Personnel::CONTRACT_TYPES as $option)<option value="{{ $option }}" @selected($value('contract_type') === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
        <div><label>Vencimiento del contrato</label><input type="date" name="contract_ends_on" value="{{ $dateValue('contract_ends_on') }}"></div>
        <div>
            <label>Turno (checador)</label>
            <select name="work_shift_id">
                <option value="">Sin turno</option>
                @foreach(\App\Models\WorkShift::where('active', true)->orWhere('id', $value('work_shift_id'))->orderBy('start_time')->get() as $shiftOption)
                    <option value="{{ $shiftOption->id }}" @selected((string) $value('work_shift_id') === (string) $shiftOption->id)>{{ $shiftOption->name }} ({{ $shiftOption->schedule_label }})</option>
                @endforeach
            </select>
        </div>
        <div><label>Jornada (horas)</label><input type="number" name="workday_hours" min="1" max="24" value="{{ $value('workday_hours') }}"></div>
        @if(auth()->user()?->canPerform('rrhh', 'sueldos'))
            <div><label>Sueldo diario</label><input type="number" name="daily_salary" min="0" step="0.01" value="{{ $value('daily_salary') }}"></div>
        @endif
        <div><label>Días de vacaciones pendientes</label><input type="number" name="pending_vacation_days" min="0" step="1" value="{{ old('pending_vacation_days', $person?->pending_vacation_days ?? 0) }}"></div>
        <div><label>Número de cuenta</label><input name="account_number" value="{{ $value('account_number') }}" maxlength="50"></div>
        <div>
            <label>Tipo de cuenta</label>
            <select name="account_type">
                <option value="">Selecciona una opción</option>
                @foreach($options['account_type'] as $option)<option value="{{ $option }}" @selected($value('account_type') === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
        <div class="wide" style="display:flex; gap:24px; flex-wrap:wrap;">
            <label class="pf-check"><input type="checkbox" name="active" value="1" @checked(old('active', $person?->active ?? true))> Activo</label>
            <label class="pf-check"><input type="hidden" name="food_allowance" value="0"><input type="checkbox" name="food_allowance" value="1" @checked(old('food_allowance', $person?->food_allowance))> Derecho a alimentos</label>
        </div>
    </div>
</section>

<section class="pf-form-section">
    <h3><i class="bi bi-person"></i> Datos personales</h3>
    <div class="pf-form-grid">
        <div>
            <label>Estado civil</label>
            <select name="marital_status">
                <option value="">Selecciona una opción</option>
                @foreach($options['marital_status'] as $option)<option value="{{ $option }}" @selected($value('marital_status') === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
        <div>
            <label>Tipo de sangre</label>
            <select name="blood_type">
                <option value="">Selecciona una opción</option>
                @foreach($options['blood_type'] as $option)<option value="{{ $option }}" @selected($value('blood_type') === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
        <div><label>Dependientes económicos</label><input type="number" name="dependents" min="0" max="30" value="{{ $value('dependents') }}"></div>
        <div><label>Lugar de nacimiento</label><input name="birthplace" value="{{ $value('birthplace') }}" maxlength="120"></div>
        <div><label>Nacionalidad</label><input name="nationality" value="{{ $value('nationality') }}" maxlength="60"></div>
        <div><label>Discapacidad</label><input name="disability" value="{{ $value('disability') }}" maxlength="120" placeholder="Ninguna"></div>
        <div>
            <label>Escolaridad</label>
            <select name="education_level">
                <option value="">Selecciona una opción</option>
                @foreach($options['education_level'] as $option)<option value="{{ $option }}" @selected($value('education_level') === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
        <div class="span-2"><label>Carrera</label><input name="career" value="{{ $value('career') }}" maxlength="120"></div>
        <div><label>Talla de overol</label><input name="overall_size" value="{{ $value('overall_size') }}" maxlength="10"></div>
        <div><label>Talla de bota de casquillo</label><input name="safety_boot_size" value="{{ $value('safety_boot_size') }}" maxlength="10"></div>
        <div><label>Talla de bota de hule</label><input name="rubber_boot_size" value="{{ $value('rubber_boot_size') }}" maxlength="10"></div>
    </div>
</section>

<section class="pf-form-section">
    <h3><i class="bi bi-telephone"></i> Contacto</h3>
    <div class="pf-form-grid">
        <div><label>Teléfono</label><input name="phone" value="{{ $value('phone') }}" maxlength="40"></div>
        <div class="span-2"><label>Correo</label><input type="email" name="email" value="{{ $value('email') }}" maxlength="150"></div>
        <div class="wide"><label>Domicilio</label><input name="address" value="{{ $value('address') }}" maxlength="255"></div>
        <div class="span-2"><label>Contacto de emergencia</label><input name="emergency_contact_name" value="{{ $value('emergency_contact_name') }}" maxlength="150"></div>
        <div><label>Teléfono de emergencia</label><input name="emergency_contact_phone" value="{{ $value('emergency_contact_phone') }}" maxlength="40"></div>
        <div class="wide"><label>Observaciones</label><textarea name="notes" rows="2" maxlength="2000">{{ $value('notes') }}</textarea></div>
    </div>
</section>

@php($driver = $person?->drivers()->first())
<section class="pf-form-section">
    <h3><i class="bi bi-person-vcard"></i> Licencia de conducir</h3>
    <div class="pf-form-grid">
        <div>
            <label for="driver_license">Tipo de licencia</label>
            <select id="driver_license" name="driver_license">
                <option value="">No maneja unidades</option>
                @foreach(\App\Models\Driver::LICENSE_TYPES as $type)
                    <option value="{{ $type }}" @selected(old('driver_license', $driver?->active ? $driver->license : null) === $type)>Tipo {{ $type }}</option>
                @endforeach
            </select>
        </div>
        <div><label for="driver_license_expires_at">Vencimiento</label>
            <input type="date" id="driver_license_expires_at" name="driver_license_expires_at" value="{{ old('driver_license_expires_at', $driver?->active ? $driver->license_expires_at?->format('Y-m-d') : null) }}"></div>
        <div class="form-hint" style="align-self:end;">Con licencia, el colaborador aparece en Conductores; sin tipo, deja de estar activo como conductor.</div>
    </div>
</section>

<section class="pf-form-section">
    <h3><i class="bi bi-camera"></i> Fotografía</h3>
    <div style="max-width:520px;">
        @include('personnel.partials.photo-picker', ['photoUrl' => $person?->photo_url])
    </div>
</section>
