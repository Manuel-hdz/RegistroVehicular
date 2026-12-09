@php($driver = $driver ?? null)

<div class="form-grid">
    <div class="wide">
        <label for="driver_personnel_id">Personal registrado</label>
        <select
            id="driver_personnel_id"
            class="searchable-select"
            name="personnel_id"
            data-name-target="#driver_name_display"
            data-employee-target="#driver_employee_display"
        >
            <option value=""></option>
            @foreach($personnelOptions as $personnel)
                <option
                    value="{{ $personnel->id }}"
                    data-personnel-name="{{ $personnel->full_name }}"
                    data-employee-number="{{ $personnel->employee_number }}"
                    @selected(old('personnel_id', $driver?->personnel_id) == $personnel->id)
                >
                    {{ $personnel->employee_number }} - {{ $personnel->full_name }}{{ $personnel->position ? ' / '.$personnel->position : '' }}
                </option>
            @endforeach
        </select>
        <small class="form-hint">{{ $driver ? 'El nombre y el número de empleado se toman del personal seleccionado.' : 'Selecciona a la persona desde RRHH para enlazar este conductor.' }}</small>
    </div>
    <div>
        <label>Nombre</label>
        <input id="driver_name_display" value="{{ $driver && ! old('personnel_id', $driver->personnel_id) ? $driver->name : '' }}" readonly>
    </div>
    <div>
        <label>Número de empleado</label>
        <input id="driver_employee_display" value="{{ $driver && ! old('personnel_id', $driver->personnel_id) ? $driver->employee_number : '' }}" readonly>
    </div>
    <div>
        <label for="driver_license">Tipo de licencia</label>
        <select id="driver_license" name="license" required>
            <option value="">Selecciona un tipo</option>
            @foreach(\App\Models\Driver::LICENSE_TYPES as $licenseType)
                <option value="{{ $licenseType }}" @selected(old('license', $driver?->license) === $licenseType)>Tipo {{ $licenseType }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="driver_license_expires_at">Fecha de vencimiento</label>
        <input id="driver_license_expires_at" type="date" name="license_expires_at" value="{{ old('license_expires_at', optional($driver?->license_expires_at)->format('Y-m-d')) }}" required>
    </div>
    <div>
        <label class="check-inline"><input type="checkbox" name="active" value="1" @checked($driver ? old('active', $driver->active) : true)> Activo</label>
    </div>
</div>
