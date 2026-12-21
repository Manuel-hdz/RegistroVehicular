<div class="form-grid">
    <div><label for="failed_on">Fecha *</label><input type="date" id="failed_on" name="failed_on" value="{{ old('failed_on', $failure->failed_on->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
    <div><label for="serial">Serie *</label><input id="serial" name="serial" list="serialList" maxlength="40" value="{{ old('serial', $failure->serial) }}" required></div>
    <div>
        <label for="failure">Falla *</label>
        <select id="failure" name="failure" required>
            <option value="">Seleccione…</option>
            @foreach(\App\Models\DetectorFailure::FAILURES as $o)<option @selected(old('failure', $failure->failure) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="cost_center">Centro de costo *</label>
        <select id="cost_center" name="cost_center" required>
            <option value="">Seleccione…</option>
            @foreach(\App\Models\DetectorFailure::COST_CENTERS as $o)<option @selected(old('cost_center', $failure->cost_center) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div style="grid-column:1 / -1;"><label for="repair">Reparación</label><input id="repair" name="repair" maxlength="255" value="{{ old('repair', $failure->repair) }}"></div>
    <div>
        <label for="status">Estado *</label>
        <select id="status" name="status" required>
            @foreach(\App\Models\DetectorFailure::STATUSES as $o)<option @selected(old('status', $failure->status) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div><label for="closed_on">Fecha de cierre</label><input type="date" id="closed_on" name="closed_on" value="{{ old('closed_on', $failure->closed_on?->toDateString()) }}" max="{{ today()->toDateString() }}"></div>
</div>
<datalist id="serialList">@foreach($serials as $s)<option value="{{ $s }}">@endforeach</datalist>
