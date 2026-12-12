@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Recorrido {{ $inspection->folio }}</h2>
            <p>{{ $inspection->inspected_on->format('d/m/Y') }} · {{ $inspection->responsible }}{{ $inspection->notes ? ' · '.$inspection->notes : '' }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('safety.inspections.index') }}"><i class="bi bi-arrow-left"></i> Recorridos</a>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('safety.inspections.edit', $inspection) }}"><i class="bi bi-pencil"></i> Editar</a>@endif
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Área / lugar</th><th style="min-width:200px;">Anomalía</th><th>Responsable</th><th>Compromiso</th><th>Corrección</th><th>Estado</th></tr></thead>
            <tbody>
                @foreach($inspection->findings as $f)
                    <tr>
                        <td>{{ collect([$f->area, $f->place])->filter()->unique()->implode(' · ') ?: '—' }}</td>
                        <td>{{ $f->finding }}<div>@include('safety.partials.photo', ['side' => 'anomalia'])</div></td>
                        <td>{{ $f->responsible ?? '—' }}</td>
                        <td style="white-space:nowrap;">@if($f->closed_on){{ $f->due_on?->format('d/m/Y') ?? '—' }}@else @include('safety.partials.due', ['date' => $f->due_on]) @endif</td>
                        <td>
                            @if($f->closed_on || ! $canEdit)
                                {{ $f->correction ?? '—' }}
                                <div>@include('safety.partials.photo', ['side' => 'correccion'])</div>
                            @else
                                @include('safety.partials.close-finding')
                            @endif
                        </td>
                        <td style="white-space:nowrap;"><span class="pill {{ $f->closed_on ? 'pill-ok' : 'pill-warn' }}">{{ $f->closed_on ? 'Cerrada '.$f->closed_on->format('d/m/Y') : 'Abierta' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
