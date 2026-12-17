@extends('layouts.app')

@section('content')
@php($qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; align-items:flex-start;">
        <div style="display:flex; gap:16px; align-items:flex-start;">
            @if($part->photo_path)
                <a href="{{ asset('storage/'.$part->photo_path) }}" target="_blank"><img src="{{ asset('storage/'.$part->photo_path) }}" alt="Foto de {{ $part->name }}" style="width:120px; height:120px; object-fit:cover; border-radius:10px; border:1px solid #e5e7eb;"></a>
            @else
                <div style="width:120px; height:120px; border-radius:10px; border:1px dashed #cbd5e1; display:flex; align-items:center; justify-content:center; color:#94a3b8;"><i class="bi bi-image" style="font-size:2rem;"></i></div>
            @endif
            <div>
                <h2 style="margin:0;">{{ $part->name }}</h2>
                <p style="margin:4px 0 0; color:#4b5563;">
                    Clave <strong>{{ $part->clave ?? 'sin clave' }}</strong>
                    @if($part->legacy_code && $part->legacy_code !== $part->clave) · SISAD {{ $part->legacy_code }} @endif
                    @if($part->barcode) · Código de barras {{ $part->barcode }} @endif
                </p>
                @if($part->brand || $part->part_number || $part->compatible_models)
                    <p style="margin:4px 0 0; color:#4b5563;">
                        {{ $part->brand ?: 'Marca sin capturar' }}@if($part->part_number) · No. de parte <strong>{{ $part->part_number }}</strong>@endif
                        @if($part->compatible_models) · Para {{ $part->compatible_models }} @endif
                    </p>
                @endif
                <p style="margin:4px 0 0; color:#4b5563;">
                    {{ $part->unit ?: 'Sin unidad' }} · {{ $part->category ?: 'Sin categoría' }} · {{ $part->line ?: 'Sin línea' }}
                    · Costo de referencia ${{ number_format((float) $part->unit_cost, 2) }} {{ $part->currency ?: 'MXN' }}
                    @unless($part->active) · <span class="badge text-bg-secondary">Inactivo</span> @endunless
                </p>
                @if(is_array($part->characteristics) && $part->characteristics)
                    <p style="margin:4px 0 0;">{{ implode(', ', $part->characteristics) }}</p>
                @endif
            </div>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn btn-secondary" href="{{ route('warehouse.kardex', ['part_id' => $part->id]) }}"><i class="bi bi-journal-text"></i> Kárdex</a>
            <a class="btn btn-secondary" href="{{ route('warehouse.labels', ['materials' => [['part_id' => $part->id, 'quantity' => 1]]]) }}"><i class="bi bi-upc-scan"></i> Etiqueta</a>
        </div>
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <h3 style="margin:0 0 10px;">Existencia por almacén</h3>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%;">
            <thead><tr><th>Almacén</th><th style="text-align:right;">Existencia</th><th style="text-align:right;">Mínimo</th><th style="text-align:right;">Máximo</th></tr></thead>
            <tbody>
                @foreach($warehouses as $warehouse)
                    @php($low = $warehouse['level'] && (float) $warehouse['level']->min_quantity > 0 && $warehouse['stock'] <= (float) $warehouse['level']->min_quantity)
                    <tr>
                        <td>{{ $warehouse['cost_center']->name }}</td>
                        <td style="text-align:right; {{ $low ? 'color:#b91c1c; font-weight:800;' : '' }}">{{ $qty($warehouse['stock']) }} {{ $part->unit }}</td>
                        <td style="text-align:right;">{{ $warehouse['level'] ? $qty($warehouse['level']->min_quantity) : '—' }}</td>
                        <td style="text-align:right;">{{ $warehouse['level'] ? $qty($warehouse['level']->max_quantity) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-top:12px;">
    <h3 style="margin:0 0 10px;">Equivalencias</h3>
    <p style="margin:0 0 10px; color:#6b7280;">Otras claves o números de parte del mismo material. El lector de código de barras también las reconoce.</p>
    <table class="table align-middle" style="width:100%;">
        <thead><tr><th>Clave equivalente</th><th>Descripción</th><th>Proveedor / fabricante</th>@if($canEdit)<th></th>@endif</tr></thead>
        <tbody>
            @forelse($part->equivalences as $equivalence)
                <tr>
                    <td><strong>{{ $equivalence->code }}</strong></td>
                    <td>{{ $equivalence->description }}</td>
                    <td>{{ $equivalence->supplier }}</td>
                    @if($canEdit)
                        <td>
                            <form method="POST" action="{{ route('warehouse.material-card.equivalences.destroy', [$part, $equivalence]) }}" onsubmit="return confirm('¿Eliminar la equivalencia {{ $equivalence->code }}?');">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit" title="Eliminar"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="4" style="color:#6b7280;">Sin equivalencias.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if($canEdit)
        <form method="POST" action="{{ route('warehouse.material-card.equivalences.store', $part) }}" class="grid grid-3" style="margin-top:8px;">
            @csrf
            <div><label>Clave equivalente *</label><input name="code" required maxlength="60"></div>
            <div><label>Descripción</label><input name="description" maxlength="150"></div>
            <div><label>Proveedor / fabricante</label><input name="supplier" maxlength="120"></div>
            <div><button class="btn btn-outline-primary" type="submit"><i class="bi bi-plus-lg"></i> Agregar equivalencia</button></div>
        </form>
    @endif
</div>

@if($canEdit)
    <div class="card" style="margin-top:12px;">
        <h3 style="margin:0 0 10px;">Editar material</h3>
        <form method="POST" action="{{ route('warehouse.material-card.update', $part) }}" class="grid grid-3">
            @csrf @method('PUT')
            <div style="grid-column: span 2;"><label>Nombre *</label><input name="name" value="{{ old('name', $part->name) }}" required maxlength="150"></div>
            <div><label>Clave</label><input name="clave" value="{{ old('clave', $part->clave) }}" maxlength="30"></div>
            <div><label>Unidad</label><input name="unit" value="{{ old('unit', $part->unit) }}" list="unitOptions" maxlength="20"></div>
            <div><label>Categoría</label><input name="category" value="{{ old('category', $part->category) }}" list="categoryOptions" maxlength="100"></div>
            <div><label>Línea</label><input name="line" value="{{ old('line', $part->line) }}" list="lineOptions" maxlength="60"></div>
            <div><label>Código de barras</label><input name="barcode" value="{{ old('barcode', $part->barcode) }}" maxlength="40" placeholder="Escanéalo aquí"></div>
            <div><label>Costo de referencia</label><input type="number" step="0.01" min="0" name="unit_cost" value="{{ old('unit_cost', (float) $part->unit_cost) }}" required></div>
            <div>
                <label>Moneda</label>
                <select name="currency">
                    @foreach(['MXN' => 'Pesos', 'USD' => 'Dólares', 'EUR' => 'Euros'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('currency', $part->currency ?: 'MXN') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="grid-column: span 2;"><label>Aplicación</label><input name="application" value="{{ old('application', $part->application) }}" maxlength="150" placeholder="Equipos o usos en que se aplica"></div>
            <div><label>Marca / fabricante</label><input name="brand" value="{{ old('brand', $part->brand) }}" maxlength="80" placeholder="Ej. Caterpillar, Fleetguard"></div>
            <div><label>Número de parte del fabricante</label><input name="part_number" value="{{ old('part_number', $part->part_number) }}" maxlength="60"></div>
            <div style="grid-column: span 2;"><label>Modelos de equipo compatibles</label><input name="compatible_models" value="{{ old('compatible_models', $part->compatible_models) }}" maxlength="255" placeholder="Ej. 320D, 416F, Normet Spraymec"></div>
            <div><label>Características</label><textarea name="characteristics" rows="2" placeholder="Una por línea o separadas por coma">{{ old('characteristics', is_array($part->characteristics) ? implode("\n", $part->characteristics) : '') }}</textarea></div>
            <div style="display:flex; align-items:flex-end;"><label style="display:flex; gap:6px; align-items:center; margin:0;"><input type="checkbox" name="active" value="1" @checked(old('active', $part->active)) style="width:auto;"> Activo</label></div>
            <div style="display:flex; align-items:flex-end;"><button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar cambios</button></div>
            <datalist id="unitOptions">@foreach($units as $value)<option value="{{ $value }}">@endforeach</datalist>
            <datalist id="categoryOptions">@foreach($categories as $value)<option value="{{ $value }}">@endforeach</datalist>
            <datalist id="lineOptions">@foreach($lines as $value)<option value="{{ $value }}">@endforeach</datalist>
        </form>

        <form method="POST" action="{{ route('warehouse.material-card.photo', $part) }}" enctype="multipart/form-data" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; margin-top:16px; border-top:1px solid #e5e7eb; padding-top:14px;">
            @csrf
            <div><label>Foto del material</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></div>
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-camera"></i> {{ $part->photo_path ? 'Cambiar foto' : 'Subir foto' }}</button>
            <span class="warehouse-history-meta">JPG, PNG o WEBP, máximo 5 MB.</span>
        </form>
    </div>
@endif
@endsection
