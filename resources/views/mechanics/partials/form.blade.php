@php($mechanic = $mechanic ?? null)

<div class="form-grid">
    <div class="wide">
        <label for="mechanic_personnel_id">Personal registrado</label>
        <select
            id="mechanic_personnel_id"
            class="searchable-select"
            name="personnel_id"
            data-name-target="#mechanic_name_display"
            data-employee-target="#mechanic_employee_display"
        >
            <option value=""></option>
            @foreach($personnelOptions as $personnel)
                <option
                    value="{{ $personnel->id }}"
                    data-personnel-name="{{ $personnel->full_name }}"
                    data-employee-number="{{ $personnel->employee_number }}"
                    @selected(old('personnel_id', $mechanic?->personnel_id) == $personnel->id)
                >
                    {{ $personnel->employee_number }} - {{ $personnel->full_name }}{{ $personnel->position ? ' / '.$personnel->position : '' }}
                </option>
            @endforeach
        </select>
        <small class="form-hint">{{ $mechanic ? 'El nombre se actualiza con base en el personal seleccionado.' : 'Selecciona a la persona de RRHH para enlazar este mecánico.' }}</small>
    </div>
    <div>
        <label>Nombre</label>
        <input id="mechanic_name_display" value="{{ $mechanic && ! old('personnel_id', $mechanic->personnel_id) ? $mechanic->name : '' }}" readonly>
    </div>
    <div>
        <label>Número de empleado</label>
        <input id="mechanic_employee_display" value="{{ $mechanic && ! old('personnel_id') ? optional($mechanic->personnel)->employee_number : '' }}" readonly>
    </div>
    <div>
        <label>Salario diario (solo si RH no lo tiene)</label>
        <input type="number" step="0.01" name="daily_salary" value="{{ old('daily_salary', $mechanic?->daily_salary ?: '') }}" min="0" placeholder="Se toma del expediente de RH">
    </div>
    <div>
        <label class="check-inline"><input type="checkbox" name="active" value="1" @checked($mechanic ? old('active', $mechanic->active) : true)> Activo</label>
    </div>
</div>
