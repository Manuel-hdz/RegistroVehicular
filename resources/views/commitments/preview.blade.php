@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head"><div><h2>Revisar antes de cargar</h2><p>Minuta del {{ \Illuminate\Support\Carbon::parse($cut)->format('d/m/Y') }} · {{ number_format($total) }} compromisos · {{ $minutes }} minutas. Todavía no se guarda nada.</p></div></div>

    <div class="stat-grid" style="margin-bottom:16px;">
        @foreach(['Nuevos' => 'new', 'Actualizados' => 'updated', 'Se cierran' => 'closed', 'Cambian de semáforo' => 'reopened'] as $label => $key)
            <div class="stat-tile"><small>{{ $label }}</small><strong>{{ number_format(count($diff[$key])) }}</strong></div>
        @endforeach
    </div>

    @if($diff['conflicts'])
        <h3 class="section-title"><i class="bi bi-exclamation-triangle"></i> Cambiaron en los dos lados</h3>
        <p>Se conserva el semáforo del sistema. Si el del Excel es el correcto, cámbialo en el compromiso después de cargar.</p>
        <ul>@foreach($diff['conflicts'] as $code => $row)<li><strong>{{ $code }}</strong> {{ $row['title'] }}: Excel {{ $row['status'] }}, sistema {{ $row['system'] }}</li>@endforeach</ul>
    @endif
    @if($diff['kept'])<p><strong>{{ count($diff['kept']) }}</strong> cambiaron solo en el sistema y se conservan: {{ implode(', ', array_keys($diff['kept'])) }}.</p>@endif
    @if($diff['missing'])<p><strong>{{ count($diff['missing']) }}</strong> folios del sistema no vienen en el Excel. No se borran: {{ Str::limit(implode(', ', $diff['missing']), 300) }}.</p>@endif
    @if($diff['unknown'])<p><strong>Áreas sin departamento en el sistema:</strong> {{ implode(', ', $diff['unknown']) }}. Se cargan, pero solo las ven quienes consultan todas las áreas.</p>@endif
    @if($diff['closed'])
        <details><summary style="cursor:pointer; font-weight:600;">Compromisos que se cierran</summary><ul>@foreach($diff['closed'] as $code => $row)<li><strong>{{ $code }}</strong> {{ $row['title'] }}</li>@endforeach</ul></details>
    @endif

    <form method="POST" action="{{ route('commitments.store') }}" class="form-actions">
        @csrf
        <a class="btn btn-secondary" href="{{ route('commitments.import') }}">Cancelar</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Cargar</button>
    </form>
</div>
@endsection
