@php($part = $part ?? null)

<div class="form-grid">
    <div class="span-2">
        <label>Nombre</label>
        <input name="name" value="{{ old('name', $part?->name) }}" required>
    </div>
    <div>
        <label>Costo unitario</label>
        <input type="number" step="0.01" name="unit_cost" value="{{ old('unit_cost', $part?->unit_cost ?? 0) }}" min="0" required>
    </div>
    <div>
        <label class="check-inline"><input type="checkbox" name="active" value="1" @checked($part ? old('active', $part->active) : true)> Activa</label>
    </div>
</div>
