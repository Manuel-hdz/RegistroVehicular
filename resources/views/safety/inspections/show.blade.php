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
            <thead><tr><th>Área / lugar</th><th>Anomalía</th><th>Corrección</th><th>Estado</th></tr></thead>
            <tbody>
                @foreach($inspection->findings as $f)
                    <tr>
                        <td>{{ collect([$f->area, $f->place])->filter()->unique()->implode(' · ') ?: '—' }}</td>
                        <td>{{ $f->finding }}</td>
                        <td>
                            @if($f->closed_on || ! $canEdit)
                                {{ $f->correction ?? '—' }}
                            @else
                                <form method="POST" action="{{ route('safety.findings.close', $f) }}" style="display:flex; gap:6px; align-items:flex-start;">
                                    @csrf @method('PATCH')
                                    <textarea name="correction" rows="2" maxlength="2000" aria-label="Corrección" placeholder="Cómo se corrigió" required>{{ $f->correction }}</textarea>
                                    <button class="btn btn-sm btn-primary" type="submit" title="Cerrar anomalía"><i class="bi bi-check2"></i></button>
                                </form>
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
