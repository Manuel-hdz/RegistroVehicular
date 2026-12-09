@php
    $person = $personnel ?? null;
    $educationOptions = ['Primaria', 'Secundaria', 'Bachillerato', 'Carrera técnica', 'Licenciatura', 'Especialidad', 'Maestría', 'Doctorado'];
    $bloodOptions = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];
    $selectedEducation = old('education_level', $person?->education_level);
    $selectedBlood = old('blood_type', $person?->blood_type);
@endphp
<div>
    <label>Centro de costos</label>
    <input name="cost_control_name" value="{{ old('cost_control_name', $person?->cost_control_name) }}" maxlength="120">
</div>
<div>
    <label>Jornada (horas)</label>
    <input type="number" name="workday_hours" min="1" max="24" value="{{ old('workday_hours', $person?->workday_hours) }}">
</div>
@if(auth()->user()?->canPerform('rrhh', 'sueldos'))
    <div>
        <label>Sueldo diario</label>
        <input type="number" name="daily_salary" min="0" step="0.01" value="{{ old('daily_salary', $person?->daily_salary) }}">
    </div>
@endif
<div>
    <label>Tipo de sangre</label>
    <select name="blood_type">
        <option value="">Selecciona una opcion</option>
        @foreach($bloodOptions as $option)
            <option value="{{ $option }}" @selected($selectedBlood === $option)>{{ $option }}</option>
        @endforeach
        @if($selectedBlood && ! in_array($selectedBlood, $bloodOptions, true))
            <option value="{{ $selectedBlood }}" selected>{{ $selectedBlood }}</option>
        @endif
    </select>
</div>
<div>
    <label>Escolaridad</label>
    <select name="education_level">
        <option value="">Selecciona una opcion</option>
        @foreach($educationOptions as $option)
            <option value="{{ $option }}" @selected($selectedEducation === $option)>{{ $option }}</option>
        @endforeach
    </select>
</div>
<div>
    <label>Carrera</label>
    <input name="career" value="{{ old('career', $person?->career) }}" maxlength="120">
</div>
<div>
    <label>Lugar de nacimiento</label>
    <input name="birthplace" value="{{ old('birthplace', $person?->birthplace) }}" maxlength="120">
</div>
<div>
    <label>Nacionalidad</label>
    <input name="nationality" value="{{ old('nationality', $person?->nationality) }}" maxlength="60">
</div>
<div>
    <label>Dependientes económicos</label>
    <input type="number" name="dependents" min="0" max="30" value="{{ old('dependents', $person?->dependents) }}">
</div>
<div>
    <label>Discapacidad</label>
    <input name="disability" value="{{ old('disability', $person?->disability) }}" maxlength="120" placeholder="Ninguna">
</div>
<div style="display:flex; align-items:flex-end;">
    <label style="display:flex; gap:6px; align-items:center; margin:0;">
        <input type="hidden" name="food_allowance" value="0">
        <input type="checkbox" name="food_allowance" value="1" @checked(old('food_allowance', $person?->food_allowance)) style="width:auto;"> Derecho a alimentos
    </label>
</div>
<div style="grid-column: 1/-1;">
    <label>Observaciones</label>
    <textarea name="notes" rows="2" maxlength="2000">{{ old('notes', $person?->notes) }}</textarea>
</div>
