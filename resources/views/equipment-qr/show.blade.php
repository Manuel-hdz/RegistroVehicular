@extends('layouts.app')

@section('content')
@php($unit = $vehicle->meter_type === 'km' ? 'km' : 'h')
@php($meter = $vehicle->meter_type === 'km' ? 'odómetro' : 'horómetro')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $vehicle->identifier }}{{ $vehicle->unit_name ? ' · '.$vehicle->unit_name : '' }}</h2>
            <p>{{ collect([$vehicle->family, $vehicle->area, $vehicle->make_model])->filter()->implode(' · ') }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('equipment-qr.scan') }}"><i class="bi bi-qr-code-scan"></i> Escanear otro</a>
        </div>
    </div>
    @if($canPhoto && $vehicle->photo_url)
        <img src="{{ $vehicle->photo_url }}" alt="Foto de {{ $vehicle->identifier }}" style="max-width:100%; max-height:220px; object-fit:contain; display:block; margin:0 auto 12px;">
    @endif
    <div class="stat-grid">
        <div class="stat-tile"><small>Estado</small><strong>{{ $vehicle->active ? 'Activo' : 'Baja' }} · {{ $vehicle->availability === 'available' ? 'Disponible' : 'No disponible' }}</strong></div>
        <div class="stat-tile"><small>Última lectura</small><strong>{{ $lastReading ? number_format((float) $lastReading->reading, 1).' '.$unit : 'Sin lectura' }}</strong>
            @if($lastReading)<small>{{ $lastReading->read_on->format('d/m/Y') }}</small>@endif</div>
        @if($preventive)
            <div class="stat-tile"><small>Preventivo</small>
                <strong><span class="pill {{ ['vencido' => 'pill-danger', 'proximo' => 'pill-warn', 'al_dia' => 'pill-ok', 'sin_lectura' => 'pill-info'][$preventive['status']] }}">{{ \App\Services\PreventiveSchedule::STATUSES[$preventive['status']] }}</span></strong>
                <small>{{ $preventive['plan']->name }} a las {{ number_format($preventive['next']) }} {{ $unit }}{{ $preventive['remaining'] !== null ? ' · faltan '.number_format($preventive['remaining'], 1) : '' }}</small></div>
        @endif
    </div>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-clipboard2-check"></i> Checklist de hoy</h3>
    @if($todayChecklist)
        <p><a href="{{ route('checklists.show', $todayChecklist) }}">{{ $todayChecklist->checked_at->format('H:i') }} · {{ $todayChecklist->operator_name }}</a>
            <span class="pill {{ $todayChecklist->critical_failure ? 'pill-danger' : ($todayChecklist->failures ? 'pill-warn' : 'pill-ok') }}">{{ $todayChecklist->critical_failure ? 'Falla crítica' : ($todayChecklist->failures ? $todayChecklist->failures.' falla(s)' : 'Todo bien') }}</span></p>
    @else
        <p class="text-soft">Todavía no se hace el checklist de hoy.</p>
    @endif
    @if($canChecklist)
        <a class="btn btn-primary" href="{{ route('checklists.create', $vehicle->identifier) }}" style="width:100%; padding:12px;"><i class="bi bi-clipboard2-check"></i> {{ $todayChecklist ? 'Hacer otro checklist' : 'Hacer checklist' }}</a>
    @endif
</div>

@if($vehicle->meter_type && $canReadings)
    <div class="card">
        <h3 class="section-title"><i class="bi bi-speedometer2"></i> Capturar {{ $meter }}</h3>
        <form method="POST" action="{{ route('preventive.reading.store', $vehicle) }}">
            @csrf
            <input type="hidden" name="read_on" value="{{ now()->toDateString() }}">
            <label for="reading">Lo que marca el {{ $meter }} ({{ $unit }}) *</label>
            <input id="reading" name="reading" type="number" inputmode="decimal" step="0.1" min="{{ (float) ($lastReading?->reading ?? 0) }}" required style="font-size:1.4rem;" value="{{ old('reading') }}">
            @error('reading')<div class="text-danger">{{ $message }}</div>@enderror
            <button class="btn btn-primary" type="submit" style="width:100%; margin-top:10px; padding:12px;"><i class="bi bi-check-lg"></i> Guardar lectura</button>
        </form>
    </div>
@endif

@if($canWorkOrders)
    <div class="card">
        <h3 class="section-title"><i class="bi bi-exclamation-triangle"></i> Reportar falla</h3>
        <form method="POST" action="{{ route('repairs.store') }}">
            @csrf
            <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
            <input type="hidden" name="type" value="correctivo">
            <input type="hidden" name="started_at" value="{{ now()->format('Y-m-d H:i') }}">
            <input type="hidden" name="reported_by" value="{{ auth()->user()->name }}">
            <label for="reported_issue">¿Qué falla tiene? *</label>
            <textarea id="reported_issue" name="reported_issue" rows="3" maxlength="1000" required>{{ old('reported_issue') }}</textarea>
            @if($vehicle->meter_type)
                <label for="meter_reading" style="margin-top:8px;">{{ ucfirst($meter) }} ({{ $unit }})</label>
                <input id="meter_reading" name="meter_reading" type="number" inputmode="decimal" step="0.1" min="0">
            @endif
            <button class="btn btn-danger" type="submit" style="width:100%; margin-top:10px; padding:12px;"><i class="bi bi-clipboard2-pulse"></i> Abrir orden de trabajo</button>
        </form>
    </div>
@endif

<div class="card">
    <h3 class="section-title"><i class="bi bi-clipboard2-pulse"></i> Órdenes abiertas</h3>
    @forelse($openOrders as $order)
        <div style="padding:6px 0; border-bottom:1px solid #eee;">
            <a href="{{ route('repairs.show', $order) }}">{{ $order->folio }}</a>
            <span class="pill {{ $order->statusPill() }}">{{ \App\Models\Repair::STATUSES[$order->status] }}</span>
            <div class="text-soft" style="font-size:13px;">{{ $order->started_at?->format('d/m/Y H:i') }} · {{ \Illuminate\Support\Str::limit($order->reported_issue ?: (\App\Models\Repair::TYPES[$order->type] ?? ''), 90) }}</div>
        </div>
    @empty
        <p class="text-soft">Sin órdenes abiertas.</p>
    @endforelse
    <a class="btn btn-secondary" href="{{ route('service-orders.equipment', $vehicle) }}" style="margin-top:10px;"><i class="bi bi-clock-history"></i> Historial completo</a>
</div>
{{-- Al escanear: si el equipo no tiene checklist hoy, se le pide al operador (no después de guardar algo en esta página). --}}
@if($canChecklist && ! $todayChecklist && ! session('status'))
    <dialog id="checklistPrompt" style="border:0; border-radius:16px; padding:22px; max-width:340px; width:90vw; text-align:center; box-shadow:0 10px 40px rgba(0,0,0,.3);">
        <i class="bi bi-clipboard2-check" style="font-size:44px; color:#0f6b4a;"></i>
        <h3 style="margin:8px 0 6px;">Checklist diario pendiente</h3>
        <p style="margin:0 0 16px;">{{ $vehicle->identifier }} todavía no tiene el checklist de hoy. Hazlo antes de operar el equipo.</p>
        <a class="btn btn-primary" href="{{ route('checklists.create', $vehicle->identifier) }}" style="display:block; padding:12px; margin-bottom:8px;"><i class="bi bi-clipboard2-check"></i> Hacer checklist ahora</a>
        <button class="btn btn-secondary" type="button" style="width:100%;" onclick="this.closest('dialog').close()">Ahora no</button>
    </dialog>
    <script>
        (function () {
            var d = document.getElementById('checklistPrompt');
            if (d && typeof d.showModal === 'function') { d.showModal(); }
        })();
    </script>
@endif
@endsection
