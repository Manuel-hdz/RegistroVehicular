@extends('layouts.app')

@section('content')
@include('maintenance.partials.tabs')
@push('head')
<style>
  /* Evitar conflicto con Bootstrap .modal */
  .backdrop { z-index: 1060; }
  .backdrop .modal { display: block !important; position: relative; width: min(560px, 92vw); }
  .backdrop .modal header { border-radius: 10px 10px 0 0; }
  .backdrop .modal .content { max-height: 70vh; overflow:auto; }
  /* Icono más grande y clicable */
  .maint-icon svg { width: 72px; height: 72px; }
  .maint-icon i { font-size: 72px; line-height: 1; }
  .maint-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(280px, 1fr)); gap:12px; }
  .maint-unit { display:flex; align-items:center; gap:12px; padding:12px 14px; border:1px solid #e5e7eb; border-radius:18px; background:#fff; min-width:0; }
  .maint-unit > div { min-width:0; }
  .maint-unit .maint-icon { flex:0 0 auto; border-color:transparent; background:transparent; padding:6px; box-shadow:none; }
  .maint-unit .pill { margin-top:6px; }
  .maint-link { display:inline-block; margin-top:8px; font-size:14px; font-weight:600; }
  .maint-note { font-size:14px; color:#9a3412; margin-top:6px; overflow-wrap:anywhere; }
  @media (max-width: 576px){
    .maint-icon svg { width: 64px; height: 64px; }
    .maint-icon i { font-size: 64px; }
  }
</style>
@endpush
<div class="card">
    <div class="page-head">
        <div>
            <h2>Estado de unidades</h2>
            <p>Toca el ícono de una unidad para marcarla como disponible o no disponible.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-primary" href="{{ route('equipment-qr.scan') }}"><i class="bi bi-qr-code-scan"></i> Escanear QR</a>
        </div>
    </div>
    <div class="maint-grid">
    @forelse($vehicles as $v)
        @php
            $color = $v->availability === 'available' ? '#16a34a' : '#dc2626';
            $title = $v->identifier ?: ($v->model ? $v->model.' '.$v->year : 'Unidad');
        @endphp
        <div class="maint-unit">
                <button type="button" class="maint-icon btn btn-icon" style="color: {{ $color }};"
                    title="Cambiar estado" aria-label="Cambiar estado"
                    data-update-url="{{ route('maintenance.update', $v) }}"
                    data-availability="{{ $v->availability }}"
                    data-note="{{ $v->maintenance_note }}"
                    data-title="{{ $title }}">
                    @include('vehicles.partials.vtype-icon', ['type' => $v->iconType(), 'size' => 64])
                </button>
                <div>
                    <strong>{{ $title }}</strong>
                    <div><span class="pill {{ $v->availability === 'available' ? 'pill-ok' : 'pill-danger' }}">{{ $v->availability === 'available' ? 'Disponible' : 'No disponible' }}</span></div>
                    @if($v->maintenance_note)
                        <div class="maint-note">{{ $v->maintenance_note }}</div>
                    @endif
                    <a class="maint-link" href="{{ route('repairs.index', ['vehicle_id' => $v->id]) }}">Historial de reparaciones</a>
                    <a class="maint-link" href="{{ route('service-orders.equipment', $v) }}">Ficha: preventivo y servicios</a>
                </div>
        </div>
    @empty
        <p class="text-soft" style="margin:0;">No hay unidades registradas.</p>
    @endforelse
    </div>
</div>
<div class="backdrop" id="maintBackdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="maintTitle">
    <div class="modal" role="document">
        <header>
            <strong id="maintTitle">Actualizar estado</strong>
            <button class="close-x" type="button" aria-label="Cerrar" id="btnCloseMaint">×</button>
        </header>
        <div class="content">
            <form id="maintForm" method="POST" action="#" class="grid" style="gap:10px;">
                @csrf
                @method('PUT')
                <div>
                    <label>Estado</label>
                    <select name="availability" id="maintAvailability" required>
                        <option value="available">Disponible</option>
                        <option value="unavailable">No disponible</option>
                    </select>
                </div>
                <div>
                    <label>Descripción (opcional)</label>
                    <textarea name="maintenance_note" id="maintNote"></textarea>
                </div>
                <div class="btn-row end">
                    <button class="btn btn-secondary" type="button" id="btnCancelMaint">Cancelar</button>
                    <button class="btn btn-primary" type="submit">Guardar</button>
                </div>
            </form>
        </div>
    </div>
    </div>
<script>
    (function(){
        const backdrop = document.getElementById('maintBackdrop');
        const closeX = document.getElementById('btnCloseMaint');
        const cancelBtn = document.getElementById('btnCancelMaint');
        const form = document.getElementById('maintForm');
        const sel = document.getElementById('maintAvailability');
        const note = document.getElementById('maintNote');
        const title = document.getElementById('maintTitle');
        function open(){ backdrop.setAttribute('aria-hidden','false'); }
        function close(){ backdrop.setAttribute('aria-hidden','true'); }
        document.querySelectorAll('.maint-icon').forEach(function(btn){
            btn.addEventListener('click', function(){
                form.action = btn.dataset.updateUrl;
                sel.value = btn.dataset.availability || 'available';
                note.value = btn.dataset.note || '';
                title.textContent = 'Actualizar: ' + (btn.dataset.title || 'Unidad');
                open();
            });
        });
        if(closeX) closeX.addEventListener('click', close);
        if(cancelBtn) cancelBtn.addEventListener('click', close);
        if(backdrop) backdrop.addEventListener('click', function(e){ if(e.target === backdrop) close(); });
        document.addEventListener('keydown', function(e){ if(e.key === 'Escape') close(); });
    })();
</script>
@endsection
