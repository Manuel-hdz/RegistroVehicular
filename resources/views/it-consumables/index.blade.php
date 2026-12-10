@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Consumibles de impresión</h2>
            <p>Existencia de tóner, cartuchos y cintas, y a qué departamento se entregan.</p>
        </div>
    </div>

    <div class="grid grid-2" style="margin-bottom:16px;">
        <form method="POST" action="{{ route('it-consumables.move') }}" class="panel-soft">
            @csrf
            <h3 class="section-title"><i class="bi bi-arrow-left-right"></i> Registrar entrada o entrega</h3>
            <div class="form-grid">
                <div style="grid-column:1 / -1;">
                    <label for="it_consumable_id">Consumible *</label>
                    <select id="it_consumable_id" name="it_consumable_id" required>
                        <option value="">Seleccione…</option>
                        @foreach($consumables as $c)
                            <option value="{{ $c->id }}" @selected((string) old('it_consumable_id') === (string) $c->id)>{{ $c->description }}{{ $c->color ? ' · '.$c->color : '' }} ({{ $c->stock }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="direction">Movimiento *</label>
                    <select id="direction" name="direction" required>
                        <option value="salida" @selected(old('direction') !== 'entrada')>Entrega</option>
                        <option value="entrada" @selected(old('direction') === 'entrada')>Entrada</option>
                    </select>
                </div>
                <div><label for="quantity">Cantidad *</label><input type="number" min="1" max="999" id="quantity" name="quantity" value="{{ old('quantity', 1) }}" required></div>
                <div><label for="moved_on">Fecha *</label><input type="date" id="moved_on" name="moved_on" value="{{ old('moved_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div><label for="department">Departamento</label><input id="department" name="department" list="departmentList" value="{{ old('department') }}" maxlength="40"></div>
                <div style="grid-column:1 / -1;"><label for="employee">Recibe</label><input id="employee" name="employee" value="{{ old('employee') }}" maxlength="120"></div>
            </div>
            <datalist id="departmentList">@foreach($departments as $d)<option value="{{ $d }}">@endforeach</datalist>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Registrar</button>
            </div>
        </form>

        <form method="POST" action="{{ route('it-consumables.store') }}" class="panel-soft">
            @csrf
            <h3 class="section-title"><i class="bi bi-plus-square"></i> Nuevo consumible</h3>
            <div class="form-grid">
                <div style="grid-column:1 / -1;"><label for="description">Descripción *</label><input id="description" name="description" maxlength="60" required placeholder="HP 85A"></div>
                <div><label for="type">Tipo</label><input id="type" name="type" maxlength="30" list="typeList" placeholder="TONER"></div>
                <div><label for="color">Color</label><input id="color" name="color" maxlength="20" placeholder="NEGRO"></div>
                <div style="grid-column:1 / -1;"><label for="printer">Impresora</label><input id="printer" name="printer" maxlength="60"></div>
            </div>
            <datalist id="typeList"><option value="TONER"><option value="CARTUCHO"><option value="RIBBON"><option value="TAMBOR"></datalist>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;">
                <button class="btn btn-secondary" type="submit"><i class="bi bi-plus-lg"></i> Agregar</button>
            </div>
        </form>
    </div>

    <h3 class="section-title"><i class="bi bi-box-seam"></i> Existencias</h3>
    <div class="table-responsive" style="margin-bottom:16px;">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Consumible</th><th>Tipo</th><th>Color</th><th>Impresora</th><th style="text-align:right;">Existencia</th><th></th></tr></thead>
            <tbody>
                @forelse($consumables as $c)
                    <tr>
                        <td>{{ $c->description }}</td><td>{{ $c->type ?? '—' }}</td><td>{{ $c->color ?? '—' }}</td><td>{{ $c->printer ?? '—' }}</td>
                        <td style="text-align:right;"><span class="pill {{ $c->stock > 0 ? 'pill-ok' : 'pill-danger' }}">{{ $c->stock }}</span></td>
                        <td class="table-actions"><a href="{{ route('it-consumables.index', ['consumible' => $c->id]) }}#movimientos">Movimientos</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin consumibles registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="split-head" id="movimientos">
        <h3 class="section-title"><i class="bi bi-clock-history"></i> Movimientos</h3>
        @if(request('consumible'))<a href="{{ route('it-consumables.index') }}#movimientos">Ver todos</a>@endif
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Fecha</th><th>Consumible</th><th>Movimiento</th><th style="text-align:right;">Cantidad</th><th>Departamento</th><th>Recibe</th></tr></thead>
            <tbody>
                @forelse($movements as $m)
                    <tr>
                        <td>{{ $m->moved_on->format('d/m/Y') }}</td>
                        <td>{{ $m->consumable->description }}{{ $m->consumable->color ? ' · '.$m->consumable->color : '' }}</td>
                        <td><span class="pill {{ $m->direction === 'entrada' ? 'pill-info' : 'pill-warn' }}">{{ $m->direction === 'entrada' ? 'Entrada' : 'Entrega' }}</span></td>
                        <td style="text-align:right;">{{ $m->quantity }}</td>
                        <td>{{ $m->department ?? '—' }}</td><td>{{ $m->employee ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Sin movimientos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $movements->fragment('movimientos')->links() }}</div>
</div>
@endsection
