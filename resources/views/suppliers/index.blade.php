@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">Proveedores</h2>
            <p style="margin:0; color:#6b7280;">Catálogo de proveedores de Compras.</p>
        </div>
        @if($canManage)
            <a href="{{ route('suppliers.create') }}" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Nuevo proveedor</a>
        @endif
    </div>

    <form method="GET" action="{{ route('suppliers.index') }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Razón social, RFC, contacto o giro">
        </div>
        <div>
            <label>Mostrar</label>
            <select name="activo" onchange="this.form.submit()">
                <option value="si" @selected($activity === 'si')>Activos</option>
                <option value="no" @selected($activity === 'no')>Inactivos</option>
                <option value="todos" @selected($activity === 'todos')>Todos</option>
            </select>
        </div>
        <div style="display:flex; align-items:flex-end;">
            <button class="btn btn-secondary" type="submit">Buscar</button>
        </div>
    </form>
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>RFC</th>
                    <th>Razón social</th>
                    <th>Contacto</th>
                    <th>Teléfono / correo</th>
                    <th>Giro</th>
                    <th>Datos bancarios</th>
                    <th>Pedidos</th>
                    <th>Estado</th>
                    @if($canManage)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($suppliers as $supplier)
                    <tr>
                        <td><code>{{ $supplier->rfc }}</code></td>
                        <td>
                            <strong>{{ $supplier->business_name }}</strong>
                            @if($supplier->is_critical)
                                <span class="badge" style="background:#fde8e8; color:#b91c1c;">Crítico</span>
                            @endif
                            @if($supplier->address)
                                <div style="color:#6b7280; font-size:.85rem;">{{ $supplier->address }}</div>
                            @endif
                        </td>
                        <td>{{ $supplier->contact_name }}</td>
                        <td>
                            {{ $supplier->phone }}
                            @if($supplier->email)<div style="font-size:.85rem;">{{ $supplier->email }}</div>@endif
                        </td>
                        <td style="max-width:260px;">{{ $supplier->supplies }}</td>
                        <td>
                            @if($supplier->bank)
                                {{ $supplier->bank }}
                                <div style="font-size:.85rem;">
                                    @if($supplier->bank === \App\Models\Supplier::BBVA)
                                        Cuenta <code>{{ $supplier->account_number }}</code>
                                    @else
                                        CLABE <code>{{ $supplier->clabe }}</code>
                                    @endif
                                </div>
                            @else
                                <span style="color:#6b7280;">Sin capturar</span>
                            @endif
                        </td>
                        <td>{{ $supplier->purchase_orders_count }}</td>
                        <td>{{ $supplier->active ? 'Activo' : 'Inactivo' }}</td>
                        @if($canManage)
                            <td><a class="btn btn-sm btn-secondary" href="{{ route('suppliers.edit', $supplier) }}">Editar</a></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center; color:#6b7280;">No hay proveedores con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $suppliers->links() }}
</div>
@endsection
