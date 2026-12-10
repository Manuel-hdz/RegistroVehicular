@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Colados</h2>
            <p>Concreto vendido a clientes, con su remisión y cobranza.</p>
        </div>
    </div>

    @if($canEdit)
        <form method="POST" action="{{ route('pours.store') }}" class="panel-soft" style="margin-bottom:16px;">
            @csrf
            <h3 class="section-title"><i class="bi bi-truck"></i> Registrar colado</h3>
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));">
                <div><label for="poured_on">Fecha *</label><input type="date" id="poured_on" name="poured_on" value="{{ old('poured_on', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div style="grid-column:span 2;"><label for="client">Cliente *</label><input id="client" name="client" list="clientList" value="{{ old('client') }}" maxlength="120" required></div>
                <div style="grid-column:span 2;"><label for="location">Domicilio de la obra</label><input id="location" name="location" value="{{ old('location') }}" maxlength="150"></div>
                <div><label for="mix">Concreto</label><input id="mix" name="mix" list="mixList" value="{{ old('mix') }}" maxlength="60" placeholder="CONCRETO 200/20/NT"></div>
                <div>
                    <label for="pour_type">Tipo *</label>
                    <select id="pour_type" name="pour_type" required>@foreach(\App\Models\ConcretePour::TYPES as $t)<option value="{{ $t }}" @selected(old('pour_type') === $t)>{{ ucfirst(mb_strtolower($t)) }}</option>@endforeach</select>
                </div>
                <div><label for="volume">Volumen (m³) *</label><input type="number" step="0.01" min="0.01" id="volume" name="volume" value="{{ old('volume') }}" required></div>
                <div><label for="delivery_notes">Remisiones</label><input id="delivery_notes" name="delivery_notes" value="{{ old('delivery_notes') }}" maxlength="60"></div>
                <div><label for="amount">Importe</label><input type="number" step="0.01" min="0" id="amount" name="amount" value="{{ old('amount') }}"></div>
                <div style="display:flex; gap:16px; align-items:flex-end;">
                    <label class="check-inline"><input type="hidden" name="with_invoice" value="0"><input type="checkbox" name="with_invoice" value="1" @checked(old('with_invoice'))> Con factura</label>
                    <label class="check-inline"><input type="hidden" name="paid" value="0"><input type="checkbox" name="paid" value="1" @checked(old('paid'))> Pagado</label>
                </div>
            </div>
            <datalist id="clientList">@foreach($clients as $c)<option value="{{ $c }}">@endforeach</datalist>
            <datalist id="mixList">@foreach($mixes as $m)<option value="{{ $m }}">@endforeach</datalist>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Registrar</button></div>
        </form>
    @endif

    <form method="GET" class="filter-bar">
        <div><label for="desde">Desde</label><input type="date" id="desde" name="desde" value="{{ $from->toDateString() }}"></div>
        <div><label for="hasta">Hasta</label><input type="date" id="hasta" name="hasta" value="{{ $to->toDateString() }}"></div>
        <div><label for="q">Cliente o remisión</label><input id="q" name="q" value="{{ request('q') }}"></div>
        <div>
            <label for="pago">Pago</label>
            <select id="pago" name="pago"><option value="">Todos</option><option value="pendiente" @selected(request('pago') === 'pendiente')>Pendientes</option><option value="pagado" @selected(request('pago') === 'pagado')>Pagados</option></select>
        </div>
        <div class="filter-actions">
            <button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button>
            @if(request()->hasAny(['desde', 'hasta', 'q', 'pago']))<a class="btn btn-link" href="{{ route('pours.index') }}">Limpiar</a>@endif
        </div>
    </form>

    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Colados</small><strong>{{ number_format((int) $summary->pours) }}</strong></div>
        <div class="stat-tile"><small>Volumen</small><strong>{{ number_format((float) $summary->volume, 1) }} m³</strong></div>
        <div class="stat-tile"><small>Importe</small><strong>${{ number_format((float) $summary->amount, 2) }}</strong></div>
        <div class="stat-tile"><small>Pendiente de cobro</small><strong>${{ number_format((float) $summary->pending, 2) }}</strong></div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Fecha</th><th>Cliente</th><th>Obra</th><th>Concreto</th><th style="text-align:right;">m³</th><th>Remisiones</th><th style="text-align:right;">Importe</th><th>Pago</th><th></th></tr></thead>
            <tbody>
                @forelse($pours as $p)
                    <tr>
                        <td style="white-space:nowrap;">{{ $p->poured_on->format('d/m/Y') }}</td>
                        <td>{{ $p->client }}</td>
                        <td>{{ $p->location ?? '—' }}</td>
                        <td>{{ $p->mix ?? '—' }}<br><small class="text-muted">{{ ucfirst(mb_strtolower($p->pour_type)) }}{{ $p->with_invoice ? ' · con factura' : '' }}</small></td>
                        <td style="text-align:right;">{{ number_format($p->volume, 1) }}</td>
                        <td>{{ $p->delivery_notes ?? '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ $p->amount !== null ? '$'.number_format($p->amount, 2) : '—' }}</td>
                        <td>
                            @if($canEdit)
                                <form method="POST" action="{{ route('pours.paid', $p) }}">@csrf @method('PATCH')
                                    <button class="pill {{ $p->paid ? 'pill-ok' : 'pill-warn' }}" type="submit" style="border:0; cursor:pointer;" title="Cambiar estado de pago">{{ $p->paid ? 'Pagado' : 'Pendiente' }}</button>
                                </form>
                            @else
                                <span class="pill {{ $p->paid ? 'pill-ok' : 'pill-warn' }}">{{ $p->paid ? 'Pagado' : 'Pendiente' }}</span>
                            @endif
                        </td>
                        <td class="table-actions">
                            @if($canEdit && ! $p->legacy_id)
                                <form method="POST" action="{{ route('pours.destroy', $p) }}" onsubmit="return confirm('¿Eliminar este colado?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Eliminar" aria-label="Eliminar"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Sin colados en este periodo.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $pours->links() }}</div>
</div>
@endsection
