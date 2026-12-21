@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Atención de detectores</h2>
            <p>Una fila por falla. Es reincidencia cuando la misma serie repite la misma falla después de haberse reparado.</p>
        </div>
    </div>

    <details class="panel-soft" style="margin-bottom:16px;" @if($errors->any()) open @endif>
        <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-plus-square"></i> Registrar falla</summary>
        <form method="POST" action="{{ route('detector-failures.store') }}" style="margin-top:12px;">
            @csrf
            @include('detector-failures.form')
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Registrar</button></div>
        </form>
    </details>

    <form method="GET" class="form-grid" style="margin-bottom:12px;">
        <div><label for="f_serie">Serie</label><input id="f_serie" name="serie" list="serialList" value="{{ request('serie') }}"></div>
        @foreach(['centro' => ['Centro de costo', \App\Models\DetectorFailure::COST_CENTERS], 'estado' => ['Estado', \App\Models\DetectorFailure::STATUSES]] as $name => [$label, $options])
            <div>
                <label for="f_{{ $name }}">{{ $label }}</label>
                <select id="f_{{ $name }}" name="{{ $name }}">
                    <option value="">Todos</option>
                    @foreach($options as $o)<option @selected(request($name) === $o)>{{ $o }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div>
            <label for="f_reincidencias">Mostrar</label>
            <select id="f_reincidencias" name="reincidencias"><option value="">Todas las fallas</option><option value="1" @selected(request()->boolean('reincidencias'))>Solo reincidencias</option></select>
        </div>
        <div style="align-self:end;"><button class="btn btn-secondary" type="submit">Filtrar</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Fecha</th><th>Serie</th><th>Falla</th><th>Reparación</th><th>Centro</th><th>Estado y cierre</th><th>Reincidencia</th><th></th></tr></thead>
            <tbody>
                @forelse($failures as $f)
                    <tr>
                        <td>{{ $f->failed_on->format('d/m/Y') }}</td><td>{{ $f->serial }}</td><td>{{ $f->failure }}</td><td>{{ $f->repair ?? '—' }}@if($f->progressNotes->isNotEmpty())<br><small class="text-muted">Último avance {{ $f->progressNotes->first()->noted_on->format('d/m/Y') }}: {{ Str::limit($f->progressNotes->first()->note, 80) }}</small>@endif</td><td>{{ $f->cost_center }}</td>
                        <td><span class="pill {{ ['Reparado' => 'pill-ok', 'En reparación' => 'pill-info', 'Pendiente' => 'pill-warn'][$f->status] ?? 'pill-danger' }}">{{ $f->status }}</span>@if($f->closed_on)<br><small class="text-muted">{{ $f->closed_on->format('d/m/Y') }}</small>@endif</td>
                        <td>@if(in_array($f->id, $recurrent))<span class="pill pill-warn">Sí</span>@else No @endif</td>
                        <td>@include('systems-progress.actions', ['report' => $f, 'edit' => route('detector-failures.edit', $f), 'action' => route('detector-failures.progress', $f), 'label' => 'la falla'])</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty-row">Sin fallas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $failures->links() }}</div>
</div>
@endsection
