@extends('layouts.app')

@section('content')
@php($canEdit = auth()->user()->canPerform('proyectos', 'capturar'))
<div class="card">
    <div class="page-head">
        <div>
            <h2>Proyectos</h2>
            <p>Avance de cada proyecto según sus conceptos. Abre uno para ver el detalle.</p>
        </div>
    </div>

    @if($canEdit)
        @php($formatError = $errors->hasAny(['format', 'justification', 'approver_email']))
        <details class="panel-soft" style="margin-bottom:16px;" @if($formatError) open @endif>
            <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-file-earmark-word"></i> Nuevo proyecto desde el formato de autorización</summary>
            @include('projects.format-form', ['action' => route('projects.format.store')])
        </details>
        <details class="panel-soft" style="margin-bottom:16px;" @if($errors->any() && ! $formatError) open @endif>
            <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-plus-square"></i> Nuevo proyecto</summary>
            <form method="POST" action="{{ route('projects.store') }}" style="margin-top:12px;">
                @csrf
                @include('projects.form')
                <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Crear</button></div>
            </form>
        </details>
    @endif

    <form method="GET" class="form-grid" style="margin-bottom:12px;">
        <div>
            <label for="f_estado">Estado</label>
            <select id="f_estado" name="estado" onchange="this.form.requestSubmit()">
                <option value="">Todos</option>
                @foreach([\App\Models\Project::PENDING, ...\App\Models\Project::STATUSES, \App\Models\Project::REJECTED] as $o)<option @selected(request('estado') === $o)>{{ $o }}</option>@endforeach
            </select>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Proyecto</th><th>Responsable</th><th>Estado</th><th>Compromiso</th><th>Avance</th></tr></thead>
            <tbody>
                @forelse($projects as $p)
                    <tr>
                        <td><a href="{{ route('projects.show', $p) }}"><strong>{{ $p->name }}</strong></a></td>
                        <td>{{ $p->responsible ?? '—' }}</td>
                        <td>@include('projects.status', ['project' => $p])</td>
                        <td>{{ $p->due_on?->format('d/m/Y') ?? '—' }}</td>
                        <td>@include('projects.bar', ['percent' => $p->progress(), 'label' => $p->name])</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty-row">Sin proyectos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
