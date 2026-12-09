@extends('layouts.app')

@section('content')
<div class="card">
    <h2 style="margin:0 0 6px;">Caja chica</h2>
    <p style="margin:0; color:#6b7280;">Fondos de caja chica: entregas de efectivo a un responsable y su comprobación.</p>

    @if($canManage)
        <form method="POST" action="{{ route('petty-cash.funds.store') }}" class="grid grid-3" style="margin-top:14px;">
            @csrf
            <div>
                <label for="budget">Nuevo fondo ({{ $nextCode }}) · monto</label>
                <input id="budget" type="number" step="0.01" min="0.01" name="budget" value="{{ old('budget') }}" required>
            </div>
            <div>
                <label for="name">Descripción</label>
                <input id="name" name="name" value="{{ old('name') }}" maxlength="120" placeholder="Ej. Caja chica diciembre">
            </div>
            <div>
                <label for="opened_on">Fecha de apertura</label>
                <input id="opened_on" type="date" name="opened_on" value="{{ old('opened_on', now()->toDateString()) }}" required>
            </div>
            <div><button class="btn btn-primary" type="submit">Abrir fondo</button></div>
        </form>
        @if($errors->any())<div style="color:#b91c1c; margin-top:6px;">{{ $errors->first() }}</div>@endif
    @endif
</div>

<div class="card" style="margin-top:12px;">
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>Fondo</th><th>Apertura</th><th style="text-align:right;">Monto</th><th style="text-align:right;">Comprobado</th>
                    <th style="text-align:right;">Por comprobar</th><th style="text-align:right;">Disponible</th><th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($funds as $fund)
                    @php($available = $fund->budget === null ? null : (float) $fund->budget - (float) $fund->spent_sum - (float) $fund->outstanding_sum)
                    <tr>
                        <td>
                            <a href="{{ route('petty-cash.show', $fund) }}"><strong>{{ $fund->code }}</strong></a>
                            @if($fund->legacy_source)<span class="badge" style="background:#eef2ff; color:#3730a3; font-size:.7rem;">SISAD</span>@endif
                            @if($fund->name)<div style="color:#6b7280; font-size:.85rem;">{{ $fund->name }}</div>@endif
                        </td>
                        <td>{{ $fund->opened_on?->format('d/m/Y') }}</td>
                        <td style="text-align:right;">{{ $fund->budget === null ? '—' : '$'.number_format((float) $fund->budget, 2) }}</td>
                        <td style="text-align:right;">${{ number_format((float) $fund->spent_sum, 2) }}</td>
                        <td style="text-align:right;">
                            ${{ number_format((float) $fund->outstanding_sum, 2) }}
                            @if($fund->open_movements_count)<small style="color:#b45309;">({{ $fund->open_movements_count }})</small>@endif
                        </td>
                        <td style="text-align:right;">{{ $available === null ? '—' : '$'.number_format($available, 2) }}</td>
                        <td>{{ $fund->isOpen() ? 'Abierto' : 'Cerrado' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center; color:#6b7280;">No hay fondos de caja chica.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $funds->links() }}
</div>
@endsection
