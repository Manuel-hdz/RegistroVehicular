@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Servicios y tickets de Sistemas</h2>
            <p>Los tickets de los usuarios llegan aquí; los que tienen novedades salen primero. Soporte, equipos, internet, detectores, instalaciones y diseño. Las gráficas están en el <a href="{{ route('panels.sistemas') }}">Panel</a>.</p>
        </div>
    </div>

    @if($canImport)
        <form method="POST" action="{{ route('it-services.import') }}" enctype="multipart/form-data" class="panel-soft" style="margin-bottom:16px;">
            @csrf
            <h3 class="section-title"><i class="bi bi-file-earmark-spreadsheet"></i> Cargar el Excel de Sistemas</h3>
            <p style="margin:0 0 8px;">Trae los servicios y los detectores, y crea el proyecto <em>Documentación de procesos</em>, a partir de <em>Dashboard_Sistemas_Final.xlsx</em>. Se hace una sola vez, antes de capturar.</p>
            <label for="file">Archivo .xlsx *</label>
            <input type="file" id="file" name="file" accept=".xlsx" required>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-secondary" type="submit"><i class="bi bi-upload"></i> Cargar</button></div>
        </form>
    @endif

    <details class="panel-soft" style="margin-bottom:16px;" @if($errors->any() && ! $errors->has('file')) open @endif>
        <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-plus-square"></i> Registrar servicio</summary>
        <form method="POST" action="{{ route('it-services.store') }}" style="margin-top:12px;">
            @csrf
            @include('it-services.form')
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Registrar</button></div>
        </form>
    </details>

    <form method="GET" class="form-grid" style="margin-bottom:12px;">
        <div><label for="f_buscar">Buscar</label><input id="f_buscar" name="buscar" value="{{ request('buscar') }}" placeholder="Falla, equipo, tipo o responsable"></div>
        @foreach(['centro' => ['Centro de costo', \App\Models\ItService::COST_CENTERS], 'categoria' => ['Categoría', \App\Models\ItService::CATEGORIES], 'estado' => ['Estado', \App\Models\ItService::STATUSES]] as $name => [$label, $options])
            <div>
                <label for="f_{{ $name }}">{{ $label }}</label>
                <select id="f_{{ $name }}" name="{{ $name }}">
                    <option value="">Todos</option>
                    @foreach($options as $o)<option @selected(request($name) === $o)>{{ $o }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div style="align-self:end;"><label class="check-inline"><input type="checkbox" name="tickets" value="1" @checked(request('tickets'))> <span>Solo tickets de usuarios</span></label></div>
        <div style="align-self:end;"><button class="btn btn-secondary" type="submit">Filtrar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Centro</th><th>Categoría</th><th>Falla o solicitud</th><th>Estado y cierre</th><th></th></tr></thead>
            <tbody>
                @forelse($services as $s)
                    <tr>
                        <td>{{ $s->folio }}</td>
                        <td>{{ $s->reported_on->format('d/m/Y') }}</td>
                        <td>{{ $s->cost_center }}</td>
                        <td>{{ $s->category }}<br><small class="text-muted">{{ $s->type ? $s->type.' · ' : '' }}{{ $s->modality }}</small></td>
                        <td>{{ $s->request }} @if($s->it_unread)<span class="pill pill-info">Novedad</span>@endif @if($s->urgent && ! $s->isClosed())<span class="pill pill-danger">Urgente</span>@endif @if($s->requester)<br><small class="text-muted"><i class="bi bi-life-preserver"></i> Ticket de {{ $s->requester->name }}</small>@endif @if($s->responsible)<br><small class="text-muted">{{ $s->responsible }}</small>@endif @if($s->progressNotes->isNotEmpty())<br><small class="text-muted">Último avance {{ $s->progressNotes->first()->noted_on->format('d/m/Y') }}: {{ Str::limit($s->progressNotes->first()->note, 80) }}</small>@endif</td>
                        <td><span class="pill {{ ['Resuelto' => 'pill-ok', 'En proceso' => 'pill-info', 'En espera' => 'pill-warn'][$s->status] ?? 'pill-danger' }}">{{ $s->status }}</span>@if($s->closed_on)<br><small class="text-muted">{{ $s->closed_on->format('d/m/Y') }}</small>@endif</td>
                        <td>@include('systems-progress.actions', ['report' => $s, 'edit' => route('it-services.edit', $s), 'action' => route('it-services.progress', $s), 'label' => $s->folio])</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">Sin servicios.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $services->links() }}</div>
</div>
@endsection
