@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Centros de costos</h2>
            <p>Almacenes y áreas a los que se asignan usuarios, equipos y movimientos.</p>
        </div>
        <a href="{{ route('cost-centers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo centro</a>
    </div>
    <div class="table-responsive">
        <table class="table table-striped align-middle" style="width:100%">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Codigo</th>
                    <th>Nombre</th>
                    <th>Activo</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($costCenters as $costCenter)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $costCenter->code }}</td>
                        <td>{{ $costCenter->name }}</td>
                        <td>{{ $costCenter->active ? 'Si' : 'No' }}</td>
                        <td><div class="table-actions"><a class="btn btn-secondary" href="{{ route('cost-centers.edit', $costCenter) }}">Editar</a> @include('partials.delete-record', ['deletableRecord' => $costCenter])</div></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $costCenters->links() }}</div>
</div>
@endsection
