@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $vehicle->identifier }} · {{ $vehicle->unit_name ?: 'Equipo' }}</h2>
            <p>{{ collect([$vehicle->family, $vehicle->area, $vehicle->make_model, $vehicle->serial_number ? 'Serie '.$vehicle->serial_number : null])->filter()->implode(' · ') }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('maintenance.index') }}"><i class="bi bi-arrow-left"></i> Mantenimiento</a>
            <a class="btn btn-secondary" href="{{ route('repairs.index', ['vehicle_id' => $vehicle->id]) }}"><i class="bi bi-shield-check"></i> Reparaciones internas</a>
            @if($canEdit)
                <a class="btn btn-primary" href="{{ route('service-orders.create', ['vehicle_id' => $vehicle->id]) }}"><i class="bi bi-plus-lg"></i> Nueva orden para este equipo</a>
            @endif
        </div>
    </div>
    <div class="stat-grid">
        <div class="stat-tile"><small>Servicios externos</small><strong>{{ number_format($totals->sum('lines_count')) }}</strong></div>
        @foreach($totals as $total)
            <div class="stat-tile"><small>Costo en {{ \App\Models\ServiceOrder::CURRENCIES[$total->currency] ?? $total->currency }}</small><strong>${{ number_format((float) $total->amount, 2) }}</strong></div>
        @endforeach
        <div class="stat-tile"><small>Estado</small><strong>{{ $vehicle->active ? 'Activo' : 'Baja' }} · {{ $vehicle->availability === 'available' ? 'Disponible' : 'No disponible' }}</strong></div>
    </div>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Historial de servicios externos</h3>
    <div class="table-responsive">
        <table class="table table-sm table-striped align-middle" style="width:100%;">
            <thead><tr><th>Fecha</th><th>Orden</th><th>Proveedor</th><th>Sistema</th><th>Trabajo</th><th style="text-align:right;">Costo</th></tr></thead>
            <tbody>
                @forelse($activities as $activity)
                    <tr>
                        <td style="white-space:nowrap;">{{ $activity->serviceOrder->created_on->format('d/m/Y') }}</td>
                        <td><a href="{{ route('service-orders.show', $activity->serviceOrder) }}">{{ $activity->serviceOrder->folio }}</a></td>
                        <td>{{ $activity->serviceOrder->supplier_name }}</td>
                        <td>{{ $activity->system ?: '—' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($activity->description, 160) }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ (float) $activity->cost > 0 ? '$'.number_format((float) $activity->cost, 2).' '.$activity->serviceOrder->currency : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty-row">Este equipo no tiene servicios externos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $activities->links() }}</div>
</div>
@endsection
