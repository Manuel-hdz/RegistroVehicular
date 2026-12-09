@php($days = \App\Models\WorkShift::DAYS)
<form method="POST" action="{{ $shift ? route('attendance.shifts.update', $shift) : route('attendance.shifts.store') }}" class="at-filters" style="margin-top:0;">
    @csrf
    @if($shift) @method('PUT') @endif
    <div><label>Nombre *</label><input name="name" value="{{ $shift?->name }}" required maxlength="80"></div>
    <div><label>Entrada *</label><input type="time" name="start_time" value="{{ $shift ? substr($shift->start_time, 0, 5) : '' }}" required></div>
    <div><label>Salida *</label><input type="time" name="end_time" value="{{ $shift ? substr($shift->end_time, 0, 5) : '' }}" required></div>
    <div><label>Tolerancia (min) *</label><input type="number" name="tolerance_minutes" min="0" max="120" value="{{ $shift?->tolerance_minutes ?? 10 }}" required></div>
    <div style="grid-column:1 / -1;">
        <label>Días de descanso</label>
        <div style="display:flex; gap:14px; flex-wrap:wrap;">
            @foreach($days as $number => $label)
                <label style="display:flex; gap:6px; align-items:center; margin:0; text-transform:none; letter-spacing:0; font-weight:500;">
                    <input type="checkbox" name="rest_days[]" value="{{ $number }}" style="width:auto;" @checked(in_array($number, $shift?->restDays() ?? [7], true))> {{ $label }}
                </label>
            @endforeach
        </div>
    </div>
    <div style="grid-column:span 2;"><label>Notas</label><input name="notes" value="{{ $shift?->notes }}" maxlength="255"></div>
    <div style="display:flex; align-items:flex-end; gap:16px;">
        <label style="display:flex; gap:6px; align-items:center; margin:0; text-transform:none; letter-spacing:0;"><input type="checkbox" name="active" value="1" style="width:auto;" @checked($shift?->active ?? true)> Activo</label>
        <button class="btn btn-primary btn-sm" type="submit">{{ $shift ? 'Guardar' : 'Crear turno' }}</button>
    </div>
</form>
