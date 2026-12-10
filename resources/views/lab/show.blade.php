@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Muestra {{ $sample->folio }}</h2>
            <p>{{ $sample->location }}</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('lab.index') }}"><i class="bi bi-arrow-left"></i> Muestras</a>
            @if($canEdit)<a class="btn btn-primary" href="{{ route('lab.edit', $sample) }}"><i class="bi bi-pencil"></i> Editar</a>@endif
        </div>
    </div>
    <dl class="info-list">
        <div><dt>Colado</dt><dd>{{ $sample->cast_on->format('d/m/Y') }}</dd></div>
        <div><dt>Mezcla</dt><dd>{{ $sample->mix ?? '—' }}</dd></div>
        <div><dt>Tipo de obra</dt><dd>{{ $sample->sample_type ?? '—' }}</dd></div>
        <div><dt>f'c de proyecto</dt><dd>{{ number_format($sample->design_strength, 0) }} kg/cm²</dd></div>
        <div><dt>Diámetro / área</dt><dd>{{ number_format($sample->diameter, 2) }} cm / {{ number_format($sample->area(), 2) }} cm²</dd></div>
        <div><dt>Revenimiento</dt><dd>{{ $sample->slump !== null ? number_format($sample->slump, 1).' cm' : '—' }}</dd></div>
        @if($sample->notes)<div style="grid-column:1 / -1;"><dt>Observaciones</dt><dd>{{ $sample->notes }}</dd></div>@endif
    </dl>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-bar-chart-steps"></i> Rupturas a compresión</h3>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Edad</th><th>Fecha</th><th style="text-align:right;">Carga (kg)</th><th style="text-align:right;">Resistencia (kg/cm²)</th><th style="text-align:right;">% de f'c</th><th>Observaciones</th><th></th></tr></thead>
            <tbody>
                @forelse($sample->breaks as $b)
                    <tr>
                        <td>{{ $b->age_days }} días</td>
                        <td>{{ $b->tested_on->format('d/m/Y') }}</td>
                        <td style="text-align:right;">{{ number_format($b->load_kg, 0) }}</td>
                        <td style="text-align:right;">{{ number_format($b->strength($sample), 1) }}</td>
                        <td style="text-align:right;"><span class="pill {{ $b->age_days >= 28 ? ($b->percent($sample) >= 100 ? 'pill-ok' : 'pill-danger') : 'pill-info' }}">{{ number_format($b->percent($sample), 1) }}%</span></td>
                        <td>{{ $b->notes ?? '—' }}</td>
                        <td class="table-actions">
                            @if($canEdit)
                                <form method="POST" action="{{ route('lab.breaks.destroy', $b) }}" onsubmit="return confirm('¿Eliminar esta ruptura?')">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-link text-danger p-0" type="submit" title="Eliminar" aria-label="Eliminar"><i class="bi bi-trash"></i></button></form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">Sin rupturas todavía.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($canEdit)
        <form method="POST" action="{{ route('lab.breaks.store', $sample) }}" class="panel-soft" style="margin-top:12px;">
            @csrf
            <div class="form-grid" style="grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));">
                @php($nextAge = collect(\App\Models\LabSample::AGES)->first(fn ($a) => ! $sample->breaks->contains('age_days', $a)) ?? 28)
                <div><label for="age_days">Edad (días) *</label><input type="number" min="1" max="365" id="age_days" name="age_days" value="{{ old('age_days', $nextAge) }}" required></div>
                <div><label for="tested_on">Fecha *</label><input type="date" id="tested_on" name="tested_on" value="{{ old('tested_on', now()->toDateString()) }}" min="{{ $sample->cast_on->toDateString() }}" max="{{ now()->toDateString() }}" required></div>
                <div><label for="load_kg">Carga de ruptura (kg) *</label><input type="number" step="0.01" min="0.01" id="load_kg" name="load_kg" value="{{ old('load_kg') }}" required></div>
                <div style="grid-column:span 2;"><label for="bnotes">Observaciones</label><input id="bnotes" name="notes" value="{{ old('notes') }}" maxlength="500"></div>
            </div>
            <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;"><button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Registrar ruptura</button></div>
        </form>
    @endif
</div>
@endsection
