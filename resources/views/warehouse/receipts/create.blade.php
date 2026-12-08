@extends('layouts.app')

@section('content')
<div class="card" style="background:linear-gradient(135deg, #f5fff9, #ffffff 55%, #eefbf4); border-color:#cfe8d8;">
    <h2 style="margin:0 0 6px;">Recibir pedido {{ $order->folio }}</h2>
    <p style="margin:0; color:#4b5563;">
        Proveedor: <strong>{{ $order->supplier?->business_name }}</strong>
        · Requisición: {{ $order->requisition?->folio ?? '—' }}
        · {{ $order->requesting_area ?: ucwords((string) $order->department) }}
    </p>
</div>

@if($errors->any())
    <div class="alert alert-danger" style="margin-top:12px;">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif

@if($costCenters->count() > 1)
    <form method="GET" action="{{ route('warehouse.receipts.create', $order) }}" class="card" style="margin-top:12px;">
        <label for="cost_center_switch">Almacén (centro de costos)</label>
        <select id="cost_center_switch" name="cost_center_id" onchange="this.form.submit()">
            @foreach($costCenters as $center)
                <option value="{{ $center->id }}" @selected($center->id === $costCenter->id)>{{ $center->code }} - {{ $center->name }}</option>
            @endforeach
        </select>
    </form>
@endif

<form method="POST" action="{{ route('warehouse.receipts.store', $order) }}" enctype="multipart/form-data" class="grid" style="margin-top:12px;">
    @csrf
    <input type="hidden" name="cost_center_id" value="{{ $costCenter->id }}">

    <div class="card">
        <div class="grid grid-3">
            <div>
                <label for="entry_date">Fecha de recepción</label>
                <input id="entry_date" type="datetime-local" name="entry_date" value="{{ old('entry_date', now()->format('Y-m-d\TH:i')) }}" required>
            </div>
            <div>
                <label for="invoice_number">Factura / remisión</label>
                <input id="invoice_number" name="invoice_number" value="{{ old('invoice_number') }}" maxlength="40">
            </div>
            <div>
                <label for="invoice_file">Archivo de factura (PDF o imagen)</label>
                <input id="invoice_file" type="file" name="invoice_file" accept=".pdf,.jpg,.jpeg,.png,.webp">
            </div>
        </div>
        <p style="margin:10px 0 0; color:#6b7280;">Almacén: <strong>{{ $costCenter->code }} - {{ $costCenter->name }}</strong></p>
        @if($locations->isEmpty())
            <p style="color:#b91c1c;">Este almacén no tiene ubicaciones activas. Da de alta una en Almacén → Ubicaciones.</p>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Materiales por recibir</h3>
        <div class="table-responsive">
            <table class="table align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Pedido</th>
                        <th style="width:120px;">Recibido ahora</th>
                        <th>Nombre en inventario</th>
                        <th>Características</th>
                        <th>Ubicación</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $i => $item)
                        @php($pending = round((float) $item->quantity - (float) $item->received_quantity, 2))
                        <tr>
                            <td>{{ $item->line_number }}</td>
                            <td>
                                {{ $item->description }}
                                <div style="color:#6b7280; font-size:.8rem;">
                                    Pedido {{ (float) $item->quantity }} {{ $item->unit }}
                                    @if((float) $item->received_quantity > 0) · ya recibido {{ (float) $item->received_quantity }} @endif
                                    · faltan <strong>{{ $pending }}</strong>
                                </div>
                                <input type="hidden" name="materials[{{ $i }}][purchase_order_item_id]" value="{{ $item->id }}">
                            </td>
                            <td><input type="number" step="0.01" min="0" max="{{ $pending }}" name="materials[{{ $i }}][quantity]" value="{{ old('materials.'.$i.'.quantity', $pending) }}"></td>
                            <td>
                                <input name="materials[{{ $i }}][name]" value="{{ old('materials.'.$i.'.name', \Illuminate\Support\Str::limit($item->description, 150, '')) }}" maxlength="150" required>
                                @error('materials.'.$i.'.duplicate_authorized_by')
                                    <div style="color:#b91c1c; font-size:.8rem;">{{ $message }}</div>
                                    <input name="materials[{{ $i }}][duplicate_authorized_by]" placeholder="Quién autoriza el duplicado" value="{{ old('materials.'.$i.'.duplicate_authorized_by') }}">
                                @enderror
                            </td>
                            <td><input name="materials[{{ $i }}][characteristics]" value="{{ old('materials.'.$i.'.characteristics') }}" placeholder="Ej. marca, medida"></td>
                            <td>
                                <select name="materials[{{ $i }}][warehouse_location_id]">
                                    <option value="">Ubicación…</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}" @selected((int) old('materials.'.$i.'.warehouse_location_id') === $location->id)>{{ $location->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p style="color:#6b7280; font-size:.85rem;">Pon 0 en lo que no llegó; queda pendiente para otra recepción.</p>
        <div style="display:flex; gap:8px; margin-top:8px;">
            <button class="btn btn-primary" type="submit" @disabled($locations->isEmpty())>Registrar entrada</button>
            <a class="btn btn-secondary" href="{{ route('warehouse.receipts.index') }}">Cancelar</a>
        </div>
    </div>
</form>
@endsection
