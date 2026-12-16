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

    @if($canManage)
        <details style="margin-top:12px;" @if(session('bankImport') || $errors->has('archivo')) open @endif>
            <summary style="cursor:pointer; color:#173629; font-weight:600;">Cargar datos bancarios desde archivo</summary>
            <form method="POST" action="{{ route('suppliers.import-banks') }}" enctype="multipart/form-data" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-top:8px;">
                @csrf
                <div>
                    <label for="archivo">Archivo de bancos (.json)</label>
                    <input id="archivo" type="file" name="archivo" accept=".json,application/json" required>
                </div>
                <label style="display:flex; gap:6px; align-items:center;"><input type="checkbox" name="aplicar" value="1"> Guardar (sin marcar solo simula)</label>
                <button class="btn btn-secondary" type="submit">Procesar</button>
            </form>
            <p style="margin:6px 0 0; color:#6b7280; font-size:.85rem;">Solo llena proveedores que aún no tienen banco; lo ya capturado no se modifica.</p>
            @error('archivo')<div style="color:#b91c1c; margin-top:6px;">{{ $message }}</div>@enderror
            @if(session('bankImport'))
                <div class="alert {{ session('bankImport.applied') ? 'alert-success' : 'alert-info' }}" style="margin-top:8px;">
                    <strong>{{ session('bankImport.applied') ? 'Datos guardados' : 'Simulación (no se guardó nada)' }}:</strong>
                    @foreach(session('bankImport.summary') as $label => $count) {{ $label }}: {{ $count }}@if(! $loop->last) · @endif @endforeach
                </div>
            @endif
        </details>
        <details style="margin-top:8px;" @if(session('evaluationImport') || $errors->has('archivo_evaluaciones')) open @endif>
            <summary style="cursor:pointer; color:#173629; font-weight:600;">Cargar evaluaciones exportadas de SISAD</summary>
            <form method="POST" action="{{ route('suppliers.import-evaluations') }}" enctype="multipart/form-data" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-top:8px;">
                @csrf
                <div>
                    <label for="archivo_evaluaciones">Archivo de evaluaciones (.json)</label>
                    <input id="archivo_evaluaciones" type="file" name="archivo_evaluaciones" accept=".json,application/json" required>
                </div>
                <label style="display:flex; gap:6px; align-items:center;"><input type="checkbox" name="aplicar" value="1"> Guardar (sin marcar solo simula)</label>
                <button class="btn btn-secondary" type="submit">Procesar</button>
            </form>
            <p style="margin:6px 0 0; color:#6b7280; font-size:.85rem;">Se puede cargar varias veces: las evaluaciones que ya están no se duplican.</p>
            @error('archivo_evaluaciones')<div style="color:#b91c1c; margin-top:6px;">{{ $message }}</div>@enderror
            @if(session('evaluationImport'))
                <div class="alert {{ session('evaluationImport.applied') ? 'alert-success' : 'alert-info' }}" style="margin-top:8px;">
                    <strong>{{ session('evaluationImport.applied') ? 'Evaluaciones guardadas' : 'Simulación (no se guardó nada)' }}:</strong>
                    @foreach(session('evaluationImport.summary') as $label => $count) {{ $label }}: {{ $count }}@if(! $loop->last) · @endif @endforeach
                </div>
            @endif
        </details>
    @endif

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
                    <th>Evaluación</th>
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
                        <td>
                            <a href="{{ route('suppliers.evaluations', $supplier) }}" title="Ver o registrar evaluaciones">
                                @if($supplier->latestEvaluation)
                                    {{ $supplier->latestEvaluation->total_points }} / {{ \App\Models\SupplierEvaluation::MAX_POINTS }}
                                    <div style="font-size:.8rem; color:#6b7280;">{{ $supplier->latestEvaluation->evaluated_on->format('d/m/Y') }}</div>
                                @else
                                    {{ $canManage ? 'Evaluar' : 'Sin evaluar' }}
                                @endif
                            </a>
                        </td>
                        <td>{{ $supplier->active ? 'Activo' : 'Inactivo' }}</td>
                        @if($canManage)
                            <td><a class="btn btn-sm btn-secondary" href="{{ route('suppliers.edit', $supplier) }}">Editar</a></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center; color:#6b7280;">No hay proveedores con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $suppliers->links() }}
</div>
@endsection
