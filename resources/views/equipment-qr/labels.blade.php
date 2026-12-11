@extends('layouts.app')

@section('content')
<div class="card no-print">
    <div class="page-head">
        <div>
            <h2>Etiquetas QR de equipos</h2>
            <p>Cada QR abre la página del equipo en el celular: lectura, reportar falla y órdenes abiertas. Marca los que quieras e imprime.</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-secondary" type="button" onclick="document.querySelectorAll('.qr-pick').forEach(c => c.checked = true)">Marcar todos</button>
            <button class="btn btn-secondary" type="button" onclick="document.querySelectorAll('.qr-pick').forEach(c => c.checked = false)">Desmarcar</button>
            <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir marcados</button>
        </div>
    </div>
    <form method="GET" class="filter-bar">
        <div><label for="area">Área</label><select id="area" name="area"><option value="">Todas</option>@foreach($areas as $a)<option @selected(request('area') === $a)>{{ $a }}</option>@endforeach</select></div>
        <div><label for="familia">Familia</label><select id="familia" name="familia"><option value="">Todas</option>@foreach($families as $f)<option @selected(request('familia') === $f)>{{ $f }}</option>@endforeach</select></div>
        <div class="filter-wide"><label for="buscar">Buscar</label><input id="buscar" name="buscar" value="{{ request('buscar') }}"></div>
        <div class="filter-actions"><button class="btn btn-secondary" type="submit">Consultar</button></div>
    </form>
</div>

<div class="qr-sheet">
    @forelse($vehicles as $v)
        <label class="qr-label">
            <input class="qr-pick no-print" type="checkbox" checked>
            <span class="qr-code" data-qr="{{ route('equipment-qr.show', $v->identifier) }}"></span>
            <strong>{{ $v->identifier }}</strong>
            <small>{{ $v->unit_name ?: $v->family }}</small>
        </label>
    @empty
        <p class="empty-row">No hay equipos activos con ese filtro.</p>
    @endforelse
</div>

<style>
    .qr-sheet { display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:12px; }
    .qr-label { position:relative; display:flex; flex-direction:column; align-items:center; gap:2px; padding:10px; border:1px dashed #b8c4bd; border-radius:8px; background:#fff; text-align:center; break-inside:avoid; }
    .qr-label .qr-pick { position:absolute; top:6px; left:6px; }
    .qr-label .qr-code svg { width:140px; height:140px; display:block; }
    .qr-label strong { font-family:monospace; font-size:16px; }
    .qr-label small { font-size:11px; color:#555; }
    @media print {
        .no-print { display:none !important; }
        .qr-label:has(.qr-pick:not(:checked)) { display:none; }
        .qr-sheet { grid-template-columns:repeat(4, 1fr); }
    }
</style>
<script src="{{ asset('public/vendor/qrcode-generator/qrcode.js') }}"></script>
<script>
    document.querySelectorAll('[data-qr]').forEach(function (el) {
        var qr = qrcode(0, 'M');
        qr.addData(el.dataset.qr);
        qr.make();
        el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
    });
</script>
@endsection
