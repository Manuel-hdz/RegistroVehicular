@extends('layouts.app')

@section('content')
@php($canEdit = auth()->user()->canPerform('proyectos', 'capturar'))
@php($unit = $project->unit ?: 'tareas')
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $project->name }}</h2>
            <p>@include('projects.status')
                @if($project->responsible) Responsable: {{ $project->responsible }}. @endif
                @if($project->due_on) Compromiso: {{ $project->due_on->format('d/m/Y') }}. @endif</p>
            @if($project->description)<p style="white-space:pre-line;">{{ $project->description }}</p>@endif
        </div>
        <a class="btn btn-secondary" href="{{ route('projects.index') }}" style="width:auto;">Todos los proyectos</a>
    </div>

    @include('projects.authorizations')

    <div class="stat-grid" style="margin-bottom:16px;">
        <div class="stat-tile"><small>Avance general</small><strong>{{ $project->progress() === null ? '—' : $project->progress().'%' }}</strong></div>
        <div class="stat-tile"><small>Hecho</small><strong>{{ $project->items->sum('done') }} de {{ $project->items->sum('total') }} {{ $unit }}</strong></div>
        <div class="stat-tile"><small>Por hacer</small><strong>{{ $project->items->sum('total') - $project->items->sum('done') }}</strong></div>
    </div>

    <h3 class="section-title"><i class="bi bi-bar-chart-steps"></i> Avance por concepto</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Concepto</th><th>Avance</th><th>Por hacer</th><th>Hecho y total ({{ $unit }})</th></tr></thead>
            <tbody>
                @forelse($project->items as $item)
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td>@include('projects.bar', ['percent' => $item->progress(), 'label' => $item->name])</td>
                        <td>{{ $item->total - $item->done }}</td>
                        <td>
                            @if($canEdit)
                                <div style="display:flex; gap:6px; align-items:center;">
                                    <form method="POST" action="{{ route('projects.items.update', [$project, $item]) }}" style="display:flex; gap:6px; align-items:center;">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $item->name }}">
                                        <input type="number" name="done" min="0" value="{{ $item->done }}" aria-label="Hecho de {{ $item->name }}" style="width:62px; padding-inline:8px;" required> de
                                        <input type="number" name="total" min="1" value="{{ $item->total }}" aria-label="Total de {{ $item->name }}" style="width:62px; padding-inline:8px;" required>
                                        <button class="btn btn-secondary" type="submit" style="width:auto;">Guardar</button>
                                    </form>
                                    <form method="POST" action="{{ route('projects.items.destroy', [$project, $item]) }}" onsubmit="return confirm('¿Quitar este concepto del proyecto?');">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-secondary" type="submit" style="width:auto;" aria-label="Quitar {{ $item->name }}"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            @else
                                {{ $item->done }} de {{ $item->total }}
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin conceptos: agrega departamentos, etapas o lo que mida el avance.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($canEdit)
        <form method="POST" action="{{ route('projects.items.store', $project) }}" class="panel-soft" style="margin-top:16px;">
            @csrf
            <h3 class="section-title"><i class="bi bi-plus-square"></i> Agregar concepto</h3>
            <div class="form-grid">
                <div><label for="item_name">Concepto *</label><input id="item_name" name="name" maxlength="120" placeholder="Departamento, etapa…" required></div>
                <div><label for="item_done">Hecho *</label><input type="number" id="item_done" name="done" min="0" value="0" required></div>
                <div><label for="item_total">Total *</label><input type="number" id="item_total" name="total" min="1" value="10" required></div>
            </div>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Agregar</button></div>
        </form>

        <details class="panel-soft" style="margin-top:16px;" @if(old('status')) open @endif>
            <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-pencil"></i> Editar datos del proyecto</summary>
            <form method="POST" action="{{ route('projects.update', $project) }}" style="margin-top:12px;">
                @csrf @method('PUT')
                @include('projects.form')
                <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Guardar</button></div>
            </form>
        </details>
    @endif
</div>
@endsection
