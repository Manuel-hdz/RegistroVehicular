<div class="form-grid">
    <div><label for="reported_on">Fecha de reporte *</label><input type="date" id="reported_on" name="reported_on" value="{{ old('reported_on', $service->reported_on->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
    <div>
        <label for="cost_center">Centro de costo *</label>
        <select id="cost_center" name="cost_center" required>
            <option value="">Seleccione…</option>
            @foreach(\App\Models\ItService::COST_CENTERS as $o)<option @selected(old('cost_center', $service->cost_center) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="category">Categoría *</label>
        <select id="category" name="category" required>
            <option value="">Seleccione…</option>
            @foreach(\App\Models\ItService::CATEGORIES as $o)<option @selected(old('category', $service->category) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div><label for="type">Tipo</label><input id="type" name="type" list="typeList" maxlength="60" value="{{ old('type', $service->type) }}" placeholder="Laptop, Impresora, Starlink…"></div>
    <div><label for="asset">Equipo / activo</label><input id="asset" name="asset" maxlength="120" value="{{ old('asset', $service->asset) }}"></div>
    <div>
        <label for="modality">Modalidad</label>
        <select id="modality" name="modality">
            <option value="">Según la categoría</option>
            @foreach(\App\Models\ItService::MODALITIES as $o)<option @selected(old('modality', $service->modality) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div style="grid-column:1 / -1;"><label for="request">Falla o solicitud *</label><input id="request" name="request" maxlength="255" value="{{ old('request', $service->request) }}" required></div>
    <div style="grid-column:1 / -1;"><label for="action">Reparación o acción</label><textarea id="action" name="action" rows="2" maxlength="5000">{{ old('action', $service->action) }}</textarea></div>
    <div>
        <label for="status">Estado *</label>
        <select id="status" name="status" required>
            @foreach(\App\Models\ItService::STATUSES as $o)<option @selected(old('status', $service->status) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div><label for="closed_on">Fecha de cierre (si está resuelto)</label><input type="date" id="closed_on" name="closed_on" value="{{ old('closed_on', $service->closed_on?->toDateString()) }}" max="{{ today()->toDateString() }}"></div>
    <div><label for="responsible">Responsable</label><input id="responsible" name="responsible" maxlength="120" value="{{ old('responsible', $service->responsible) }}"></div>
    <div style="grid-column:1 / -1;"><label for="evidence">Evidencia o bloqueo</label><textarea id="evidence" name="evidence" rows="2" maxlength="5000">{{ old('evidence', $service->evidence) }}</textarea></div>
</div>
<datalist id="typeList">@foreach($types as $t)<option value="{{ $t }}">@endforeach</datalist>
