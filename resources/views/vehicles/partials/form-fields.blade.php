@php
    $value = fn (string $field) => old($field, $vehicle->{$field} ?? '');
    $dateValue = fn (string $field) => old($field, isset($vehicle) && $vehicle?->{$field} ? $vehicle->{$field}->format('Y-m-d') : '');
@endphp

<section class="form-section">
    <h3><i class="bi bi-card-text"></i> Identificación</h3>
    <div class="form-grid">
        <div><label>Clave</label><input name="identifier" value="{{ $value('identifier') }}"></div>
        <div><label>Nombre de unidad</label><input name="unit_name" value="{{ $value('unit_name') }}"></div>
        <div><label>Placa</label><input name="plate" value="{{ $value('plate') }}"></div>
        <div><label>Marca/modelo</label><input name="make_model" value="{{ $value('make_model') }}"></div>
        <div><label>Modelo</label><input name="model" value="{{ $value('model') }}"></div>
        <div><label>Fecha de alta</label><input type="date" name="registration_date" value="{{ $dateValue('registration_date') }}"></div>
        <div><label>Número de serie</label><input name="serial_number" value="{{ $value('serial_number') }}"></div>
        <div><label>Serie eq. adicional</label><input name="additional_serial_number" value="{{ $value('additional_serial_number') }}"></div>
        <div><label>Fecha de fabricación</label><input type="date" name="manufacture_date" value="{{ $dateValue('manufacture_date') }}"></div>
    </div>
</section>

<section class="form-section">
    <h3><i class="bi bi-geo-alt"></i> Asignación</h3>
    <div class="form-grid">
        <div>
            <label for="{{ $idPrefix }}_cost_center">Centro de costos</label>
            <select id="{{ $idPrefix }}_cost_center" name="cost_center_id">
                <option value="">Sin centro de costos asignado</option>
                @foreach($costCenters as $center)
                    <option value="{{ $center->id }}" @selected((string)old('cost_center_id', $vehicle->cost_center_id ?? '') === (string)$center->id)>{{ $center->code }} - {{ $center->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label>Área</label><input name="area" value="{{ $value('area') }}"></div>
        <div><label>Familia</label><input name="family" value="{{ $value('family') }}"></div>
        <div>
            <label for="{{ $idPrefix }}_meter_type">Se mide en</label>
            <select id="{{ $idPrefix }}_meter_type" name="meter_type">
                <option value="">Sin medidor</option>
                <option value="horas" @selected(old('meter_type', $vehicle->meter_type ?? '') === 'horas')>Horas (horómetro)</option>
                <option value="km" @selected(old('meter_type', $vehicle->meter_type ?? '') === 'km')>Kilómetros (odómetro)</option>
            </select>
        </div>
        <div><label>Asignado</label><input name="assigned_personnel" value="{{ $value('assigned_personnel') }}"></div>
        <div><label>Estado</label><input name="equipment_status" value="{{ $value('equipment_status') }}"></div>
        <div><label>Proveedor</label><input name="supplier" value="{{ $value('supplier') }}"></div>
        @if(auth()->user()?->role === 'superadmin')
            <div>
                <input type="hidden" name="active" value="0">
                <label class="check-inline" for="{{ $idPrefix }}_active"><input id="{{ $idPrefix }}_active" type="checkbox" name="active" value="1" @checked(old('active', $vehicle->active ?? true))> Activo</label>
            </div>
        @endif
    </div>
</section>

<section class="form-section">
    <h3><i class="bi bi-image"></i> Ícono en el tablero</h3>
    @php($currentIcon = (string) old('vtype', $vehicle->vtype ?? ''))
    <div class="icon-picker" role="radiogroup" aria-label="Ícono en el tablero">
        <label class="icon-choice">
            <input type="radio" name="vtype" value="" @checked($currentIcon === '')>
            <span>@include('vehicles.partials.vtype-icon', ['type' => (new \App\Models\Vehicle(['family' => old('family', $vehicle->family ?? null)]))->iconType(), 'size' => 34])<small>Según la familia</small></span>
        </label>
        @foreach(\App\Models\Vehicle::ICON_TYPES as $key => [$label])
            <label class="icon-choice">
                <input type="radio" name="vtype" value="{{ $key }}" @checked($currentIcon === $key)>
                <span>@include('vehicles.partials.vtype-icon', ['type' => $key, 'size' => 34])<small>{{ $label }}</small></span>
            </label>
        @endforeach
    </div>
    @once
        @push('head')
            <style>
                .icon-picker { display:grid; grid-template-columns:repeat(auto-fill, minmax(108px, 1fr)); gap:8px; }
                .icon-choice { margin:0; cursor:pointer; text-transform:none; letter-spacing:0; font-weight:500; position:relative; }
                .icon-choice input { position:absolute; opacity:0; }
                .icon-choice > span { display:flex; flex-direction:column; align-items:center; gap:6px; padding:10px 6px; border:1px solid #e5e7eb; border-radius:10px; color:#475569; text-align:center; height:100%; }
                .icon-choice small { font-size:.75rem; line-height:1.2; }
                .icon-choice input:checked + span { border-color:#15803d; background:#f0fdf4; color:#15803d; box-shadow:0 0 0 2px rgba(21,128,61,.15); }
                .icon-choice input:focus-visible + span { outline:2px solid #15803d; outline-offset:2px; }
            </style>
        @endpush
    @endonce
    <p class="form-hint">"Según la familia" elige el ícono automáticamente con la familia del equipo.</p>
</section>

<section class="form-section">
    <h3><i class="bi bi-gear"></i> Motor</h3>
    <div class="form-grid">
        <div><label>Tipo de motor</label><input name="engine_type" value="{{ $value('engine_type') }}"></div>
        <div class="span-2"><label>Filtros de motor</label><textarea name="engine_filters" rows="3">{{ $value('engine_filters') }}</textarea></div>
    </div>
</section>

<section class="form-section">
    <h3><i class="bi bi-folder2-open"></i> Documentos</h3>
    <div class="form-grid">
        <div>
            <label>Tenencia</label><input type="file" name="tenure" accept=".pdf,.jpg,.jpeg,.png">
            @if(!empty($vehicle?->tenure_url))<a class="form-hint" href="{{ $vehicle->tenure_url }}" target="_blank" rel="noopener">Ver archivo actual</a>@endif
        </div>
        <div>
            <label>Tarjeta de circulación</label><input type="file" name="circulation_card" accept=".pdf,.jpg,.jpeg,.png">
            @if(!empty($vehicle?->circulation_card_url))<a class="form-hint" href="{{ $vehicle->circulation_card_url }}" target="_blank" rel="noopener">Ver archivo actual</a>@endif
        </div>
        <div>
            <label>Póliza de seguro</label><input type="file" name="insurance_policy" accept=".pdf,.jpg,.jpeg,.png">
            @if(!empty($vehicle?->insurance_policy_url))<a class="form-hint" href="{{ $vehicle->insurance_policy_url }}" target="_blank" rel="noopener">Ver archivo actual</a>@endif
        </div>
        <div><label>Vence la póliza</label><input type="date" name="insurance_expires_at" value="{{ $dateValue('insurance_expires_at') }}">
            <div class="form-hint">Con la póliza vencida no se puede dar la salida.</div></div>
        <div><label>Vence la verificación</label><input type="date" name="verification_expires_at" value="{{ $dateValue('verification_expires_at') }}"></div>
    </div>
</section>
