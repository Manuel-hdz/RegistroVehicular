@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Puntos del checklist</h2>
            <p>Lo que el operador revisa cada día. Sin familia aplica a todos los equipos. Un punto crítico con falla deja el equipo no disponible.</p>
        </div>
        <div class="page-actions"><a class="btn btn-secondary" href="{{ route('checklists.index') }}"><i class="bi bi-arrow-left"></i> Checklist diario</a></div>
    </div>
    @if($canEdit)
        <form method="POST" action="{{ route('checklists.items.store') }}" class="filter-bar">
            @csrf
            <div class="filter-wide"><label for="name">Punto a revisar *</label><input id="name" name="name" maxlength="150" required value="{{ old('name') }}"></div>
            <div><label for="family">Familia</label><select id="family" name="family"><option value="">Todas</option>@foreach($families as $f)<option>{{ $f }}</option>@endforeach</select></div>
            <div><label><input type="hidden" name="critical" value="0"><input type="checkbox" name="critical" value="1"> Crítico</label></div>
            <div class="filter-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Agregar</button></div>
        </form>
        @error('name')<div class="text-danger">{{ $message }}</div>@enderror
    @endif
    <table class="table table-sm" style="width:100%;">
        <thead><tr><th>Punto</th><th>Familia</th><th>Crítico</th><th>Estado</th>@if($canEdit)<th></th>@endif</tr></thead>
        <tbody>
            @foreach($items as $item)
                <tr style="{{ $item->active ? '' : 'opacity:.55;' }}">
                    <td>{{ $item->name }}</td><td>{{ $item->family ?: 'Todas' }}</td>
                    <td>@if($item->critical)<span class="pill pill-danger">Crítico</span>@else — @endif</td>
                    <td>{{ $item->active ? 'Activo' : 'Inactivo' }}</td>
                    @if($canEdit)
                        <td><form method="POST" action="{{ route('checklists.items.toggle', $item) }}">@csrf @method('PATCH')
                            <button class="btn btn-link btn-sm" type="submit">{{ $item->active ? 'Desactivar' : 'Activar' }}</button></form></td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
