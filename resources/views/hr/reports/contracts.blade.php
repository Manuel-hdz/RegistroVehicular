@extends('layouts.app')

@section('content')
@include('hr.reports.tabs')
<div class="card">
    <form method="GET" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; margin-bottom:12px;">
        <div><label>Vencen en los próximos (días)</label><input type="number" name="dias" min="1" max="365" value="{{ $days }}"></div>
        <button class="btn btn-outline-primary" type="submit">Consultar</button>
    </form>
    <h3 style="margin-top:0;">Contratos vencidos o por vencer</h3>
    <table class="table table-sm align-middle" style="width:100%;">
        <thead><tr><th>Vence</th><th>Colaborador</th><th>Departamento</th><th>Puesto</th><th>Contrato</th></tr></thead>
        <tbody>
            @forelse($expiring as $person)
                <tr>
                    <td style="white-space:nowrap;"><span class="badge {{ $person->contract_ends_on->isPast() ? 'text-bg-danger' : 'text-bg-warning' }}">{{ $person->contract_ends_on->format('d/m/Y') }}</span></td>
                    <td><a href="{{ route('personnel.index', ['personnel_id' => $person->id]) }}">{{ $person->full_name }}</a></td>
                    <td>{{ $person->department ?: '—' }}</td>
                    <td>{{ $person->position ?: '—' }}</td>
                    <td>{{ $person->contract_type ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:#6b7280;">Ningún contrato vence en ese plazo.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="card">
    <h3 style="margin-top:0;">Colaboradores activos por tipo de contrato</h3>
    <table class="table table-sm" style="width:100%; max-width:480px;">
        <tbody>
            @foreach($byType as $type => $count)
                <tr><td>{{ $type }}</td><td style="text-align:right;">{{ $count }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin:0; color:#6b7280;">El tipo de contrato y su vencimiento se capturan en Personal › Editar › Datos laborales.</p>
</div>
@endsection
