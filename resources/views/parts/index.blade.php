@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Refacciones</h2>
            @unless($canManageParts)
                <p>Consulta compartida. Solo Almacén puede editar este catálogo.</p>
            @endunless
        </div>
        @if($canManageParts)
            <a href="{{ route('parts.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nueva refacción</a>
        @endif
    </div>
    <div class="table-responsive">
    <table class="table table-striped align-middle" style="width:100%">
        <thead>
            <tr>
                <th>#</th>
                <th>Nombre</th>
                <th>Costo</th>
                <th>Activa</th>
                @if($canManageParts)
                    <th></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach($parts as $p)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $p->name }}</td>
                    <td>${{ number_format($p->unit_cost, 2) }}</td>
                    <td>{{ $p->active ? 'Sí' : 'No' }}</td>
                    @if($canManageParts)
                        <td><div class="table-actions"><a class="btn btn-secondary" href="{{ route('parts.edit', $p) }}">Editar</a> @include('warehouse.delete-material', ['deletableMaterial' => $p])</div></td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $parts->links() }}</div>
</div>
@endsection
