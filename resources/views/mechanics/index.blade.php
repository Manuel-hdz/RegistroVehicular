@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Mecánicos</h2>
            <p>Personal de taller y su salario diario para calcular la mano de obra.</p>
        </div>
        <a href="{{ route('mechanics.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo mecánico</a>
    </div>
    <div class="table-responsive">
    <table class="table table-striped align-middle" style="width:100%">
        <thead><tr><th>#</th><th>Nombre</th><th>Numero</th><th>Salario diario</th><th>Activo</th><th></th></tr></thead>
        <tbody>
            @foreach($mechanics as $m)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $m->personnel?->full_name ?? $m->name }}</td>
                    <td>{{ $m->personnel?->employee_number ?? '-' }}</td>
                    <td>${{ number_format($m->daily_salary, 2) }}</td>
                    <td>{{ $m->active ? 'Si' : 'No' }}</td>
                    <td><div class="table-actions"><a class="btn btn-secondary" href="{{ route('mechanics.edit', $m) }}">Editar</a> @include('partials.delete-record', ['deletableRecord' => $m])</div></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    </div>
    <div class="pager">{{ $mechanics->links() }}</div>
</div>
@endsection
