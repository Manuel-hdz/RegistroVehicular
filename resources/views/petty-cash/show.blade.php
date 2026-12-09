@extends('layouts.app')

@section('content')
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="margin:0 0 6px;">
                Caja chica {{ $fund->code }}
                <span class="badge" style="background:#eef4f0; color:#173629; font-size:.8rem;">{{ $fund->isOpen() ? 'Abierto' : 'Cerrado' }}</span>
                @if($fund->legacy_source)<span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.75rem;">SISAD</span>@endif
            </h2>
            <div style="color:#4b5563;">
                {{ $fund->name }} · Apertura {{ $fund->opened_on?->format('d/m/Y') }}
                @if($fund->closed_on) · Cierre {{ $fund->closed_on->format('d/m/Y') }} @endif
            </div>
        </div>
        <div style="display:flex; gap:18px; text-align:right; flex-wrap:wrap;">
            <div><div style="color:#6b7280;">Monto</div><strong>{{ $fund->budget === null ? '—' : '$'.number_format((float) $fund->budget, 2) }}</strong></div>
            <div><div style="color:#6b7280;">Comprobado</div><strong>${{ number_format($spent, 2) }}</strong></div>
            <div><div style="color:#6b7280;">Por comprobar</div><strong style="color:#b45309;">${{ number_format($outstanding, 2) }}</strong></div>
            <div><div style="color:#6b7280;">Disponible</div><strong style="color:#166534;">{{ $available === null ? '—' : '$'.number_format($available, 2) }}</strong></div>
        </div>
    </div>
    @if($errors->any())<div class="alert alert-danger" style="margin-top:10px;">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
</div>

@if($canManage && $fund->isOpen())
    <div class="card" style="margin-top:12px;">
        <h3 style="margin-top:0;">Nueva entrega de efectivo</h3>
        <form method="POST" action="{{ route('petty-cash.movements.store', $fund) }}" class="grid grid-3">
            @csrf
            <div>
                <label for="given_on">Fecha</label>
                <input id="given_on" type="date" name="given_on" value="{{ old('given_on', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="responsible">Responsable</label>
                <input id="responsible" name="responsible" value="{{ old('responsible') }}" maxlength="120" required>
            </div>
            <div>
                <label for="department">Departamento</label>
                <input id="department" name="department" value="{{ old('department') }}" maxlength="60">
            </div>
            <div style="grid-column: span 2;">
                <label for="description">Concepto</label>
                <input id="description" name="description" value="{{ old('description') }}" maxlength="255" required>
            </div>
            <div>
                <label for="amount_given">Monto entregado</label>
                <input id="amount_given" type="number" step="0.01" min="0.01" name="amount_given" value="{{ old('amount_given') }}" required>
            </div>
            <div><button class="btn btn-primary" type="submit">Registrar entrega</button></div>
        </form>
    </div>
@endif

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>#</th><th>Fecha</th><th>Responsable</th><th>Concepto</th>
                    <th style="text-align:right;">Entregado</th><th style="text-align:right;">Gastado</th><th style="text-align:right;">Diferencia</th>
                    <th>Factura</th><th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($fund->movements as $movement)
                    <tr>
                        <td>{{ $movement->number }}</td>
                        <td>{{ $movement->given_on?->format('d/m/Y') }}</td>
                        <td>{{ $movement->responsible }}@if($movement->department)<div style="color:#6b7280; font-size:.8rem;">{{ $movement->department }}</div>@endif</td>
                        <td>{{ $movement->description }}</td>
                        <td style="text-align:right;">${{ number_format((float) $movement->amount_given, 2) }}</td>
                        <td style="text-align:right;">{{ $movement->amount_spent === null ? '—' : '$'.number_format((float) $movement->amount_spent, 2) }}</td>
                        <td style="text-align:right;">{{ $movement->amount_returned === null ? '—' : '$'.number_format((float) $movement->amount_returned, 2) }}</td>
                        <td>{{ $movement->invoice_reference }}</td>
                        <td>
                            @if($movement->status === 'open' && $canManage)
                                <form method="POST" action="{{ route('petty-cash.movements.settle', $movement) }}" style="display:flex; gap:4px; flex-wrap:wrap; min-width:260px;">
                                    @csrf @method('PATCH')
                                    <input type="number" step="0.01" min="0" name="amount_spent" placeholder="Gastado" required style="width:100px;">
                                    <input name="invoice_reference" placeholder="Factura" maxlength="120" style="width:100px;">
                                    <input type="hidden" name="settled_on" value="{{ now()->toDateString() }}">
                                    <button class="btn btn-sm btn-primary" type="submit">Comprobar</button>
                                </form>
                            @else
                                {{ $movement->status_label }}
                                @if($movement->settled_on)<div style="color:#6b7280; font-size:.8rem;">{{ $movement->settled_on->format('d/m/Y') }}</div>@endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center; color:#6b7280;">Sin movimientos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="display:flex; gap:8px; margin-top:8px;">
        <a class="btn btn-secondary" href="{{ route('petty-cash.index') }}">Volver</a>
        @if($canManage && $fund->isOpen())
            <form method="POST" action="{{ route('petty-cash.close', $fund) }}">
                @csrf @method('PATCH')
                <button class="btn btn-outline-danger" type="submit" onclick="return confirm('¿Cerrar el fondo {{ $fund->code }}?')">Cerrar fondo</button>
            </form>
        @endif
    </div>
</div>
@endsection
