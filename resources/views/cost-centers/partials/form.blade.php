@php($costCenter = $costCenter ?? null)

<div class="form-grid">
    <div>
        <label>Código</label>
        <input name="code" value="{{ old('code', $costCenter?->code) }}" required>
    </div>
    <div class="span-2">
        <label>Nombre</label>
        <input name="name" value="{{ old('name', $costCenter?->name) }}" required>
    </div>
    <div>
        <label class="check-inline"><input type="checkbox" name="active" value="1" @checked($costCenter ? old('active', $costCenter->active) : true)> Activo</label>
    </div>
</div>
