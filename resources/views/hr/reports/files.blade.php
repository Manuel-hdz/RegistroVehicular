@extends('layouts.app')

@section('content')
@include('hr.reports.tabs')
<div class="card">
    <form method="GET" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-bottom:12px;">
        <div>
            <label>Departamento</label>
            <select name="departamento">
                <option value="">Todos</option>
                @foreach($departments as $option)<option value="{{ $option }}" @selected($department === $option)>{{ $option }}</option>@endforeach
            </select>
        </div>
        <label style="display:flex; gap:6px; align-items:center;"><input type="checkbox" name="todos" value="1" @checked($all)> Incluir expedientes completos</label>
        <button class="btn btn-outline-primary" type="submit">Filtrar</button>
    </form>
    <p style="margin:0 0 8px; color:#6b7280;">{{ $rows->count() }} colaboradores activos{{ $all ? '' : ' con documentos pendientes' }}. Los documentos marcados como N/A cuentan como completos.</p>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%;">
            <thead><tr><th>No.</th><th>Nombre</th><th>Departamento</th><th style="text-align:center;">Avance</th><th>Pendientes</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $row['person']->employee_number }}</td>
                        <td><a href="{{ route('personnel.index', ['personnel_id' => $row['person']->id]) }}">{{ $row['person']->full_name }}</a></td>
                        <td>{{ $row['person']->department ?: '—' }}</td>
                        <td style="text-align:center; white-space:nowrap;"><span class="badge {{ $row['missing']->isEmpty() ? 'text-bg-success' : 'text-bg-warning' }}">{{ $row['complete'] }} de {{ $total }}</span></td>
                        <td style="font-size:.85rem; color:#4b5563;">{{ $row['complete'] === 0 ? 'Sin documentos' : ($row['missing']->implode(', ') ?: 'Completo') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="color:#6b7280;">No hay expedientes pendientes.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
