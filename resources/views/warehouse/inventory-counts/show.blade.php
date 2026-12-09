@extends('layouts.app')

@section('content')
@php($qty = fn ($n) => $n === null ? '' : rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Conteo {{ $count->folio }} · {{ $count->status_label }}</h2>
            <p style="margin:0; color:#4b5563;">
                {{ $count->costCenter->name }}{{ $count->category ? ' · '.$count->category : '' }}{{ $count->description ? ' · '.$count->description : '' }}
                · Abierto {{ $count->created_at->format('d/m/Y H:i') }} por {{ $count->startedBy?->name }}
                @if($count->applied_at) · Aplicado {{ $count->applied_at->format('d/m/Y H:i') }} por {{ $count->appliedBy?->name }} @endif
            </p>
            <p style="margin:6px 0 0;"><strong>{{ (int) $summary->counted }}</strong> de {{ (int) $summary->total }} contados · <strong>{{ (int) $summary->differences }}</strong> con diferencia</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn btn-secondary" href="{{ route('warehouse.counts.export', $count) }}"><i class="bi bi-download"></i> Descargar CSV</a>
            <a class="btn btn-secondary" href="{{ route('warehouse.counts.index', ['cost_center_id' => $count->cost_center_id]) }}">Volver</a>
        </div>
    </div>

    @if($canCount)
        <form method="POST" action="{{ route('warehouse.counts.import', $count) }}" enctype="multipart/form-data" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap; margin-top:14px;">
            @csrf
            <div>
                <label>Cargar lo contado desde CSV</label>
                <input type="file" name="file" accept=".csv,text/csv" required>
            </div>
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-upload"></i> Cargar</button>
            <span class="warehouse-history-meta">Descarga el CSV, llena la columna "Contado" y vuelve a cargarlo.</span>
        </form>
    @endif

    <form method="GET" action="{{ route('warehouse.counts.show', $count) }}" class="grid grid-3" style="margin-top:14px;">
        <div>
            <label>Mostrar</label>
            <select name="filtro" onchange="this.form.submit()">
                <option value="">Todas las partidas</option>
                <option value="pendientes" @selected($filter === 'pendientes')>Sin contar</option>
                <option value="diferencias" @selected($filter === 'diferencias')>Con diferencia</option>
            </select>
        </div>
        <div>
            <label>Buscar</label>
            <input name="search" value="{{ $search }}" placeholder="Clave o nombre">
        </div>
        <div style="display:flex; align-items:flex-end;"><button class="btn btn-secondary" type="submit">Buscar</button></div>
    </form>
</div>

<div class="card" style="margin-top:12px;">
    <form method="POST" action="{{ route('warehouse.counts.lines', $count) }}">
        @csrf @method('PATCH')
        <div class="table-responsive">
            <table class="table align-middle" style="width:100%">
                <thead>
                    <tr>
                        <th>Clave</th><th>Material</th>
                        <th style="text-align:right;">Sistema al abrir</th>
                        @if($count->isCounting())<th style="text-align:right;">Sistema ahora</th>@endif
                        <th style="width:130px;">Contado</th>
                        <th style="text-align:right;">Diferencia</th>
                        <th>Comentarios</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($lines as $line)
                        @php($reference = $count->isCounting() ? (float) ($current[$line->part_id] ?? 0) : (float) $line->system_quantity)
                        @php($difference = $count->isCounting() ? ($line->counted_quantity === null ? null : (float) $line->counted_quantity - $reference) : $line->adjustment_quantity)
                        <tr>
                            <td>{{ $line->part->clave }}</td>
                            <td>{{ $line->part->name }}{{ is_array($line->part->characteristics) && $line->part->characteristics ? ' ('.implode(', ', $line->part->characteristics).')' : '' }} <small style="color:#6b7280;">{{ $line->part->unit }}</small></td>
                            <td style="text-align:right;">{{ $qty($line->system_quantity) }}</td>
                            @if($count->isCounting())<td style="text-align:right;">{{ $qty($reference) }}</td>@endif
                            <td>
                                @if($canCount)
                                    <input type="number" step="0.01" min="0" name="lines[{{ $line->id }}][counted_quantity]" value="{{ $line->counted_quantity === null ? '' : (float) $line->counted_quantity }}">
                                @else
                                    {{ $qty($line->counted_quantity) ?: '—' }}
                                @endif
                            </td>
                            <td style="text-align:right; font-weight:700; color:{{ $difference === null || abs((float) $difference) < 0.005 ? '#6b7280' : ((float) $difference > 0 ? '#15803d' : '#b91c1c') }};">
                                {{ $difference === null ? '—' : ((float) $difference > 0 ? '+' : '').$qty($difference) }}
                            </td>
                            <td>
                                @if($canCount)
                                    <input name="lines[{{ $line->id }}][comments]" value="{{ $line->comments }}" maxlength="255">
                                @else
                                    {{ $line->comments }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="color:#6b7280;">Sin partidas con ese filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($canCount && $lines->count())
            <button class="btn btn-primary" type="submit"><i class="bi bi-save"></i> Guardar esta página</button>
        @endif
    </form>
    {{ $lines->links() }}
</div>

@if($canApply || $canCount)
    <div class="card" style="margin-top:12px; display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        @if($canApply)
            <form method="POST" action="{{ route('warehouse.counts.apply', $count) }}" onsubmit="return confirm('¿Aplicar los ajustes? Los sobrantes entran y los faltantes salen del almacén. No se puede deshacer.');">
                @csrf @method('PATCH')
                <button class="btn btn-success" type="submit"><i class="bi bi-check2-all"></i> Aplicar ajustes</button>
            </form>
        @endif
        <form method="POST" action="{{ route('warehouse.counts.cancel', $count) }}" onsubmit="return confirm('¿Cancelar el conteo? No se ajusta nada.');">
            @csrf @method('PATCH')
            <button class="btn btn-outline-danger" type="submit">Cancelar conteo</button>
        </form>
        <span class="warehouse-history-meta">Al aplicar, la diferencia se calcula contra la existencia actual del sistema. Las partidas sin contar no se ajustan.@unless($canApply) Solo el administrador de Almacén puede aplicar.@endunless</span>
    </div>
@endif
@endsection
