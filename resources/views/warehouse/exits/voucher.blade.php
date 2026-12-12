@extends('layouts.app')

@section('content')
<div class="card" style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; gap:16px; align-items:flex-start; flex-wrap:wrap; border-bottom:1px solid rgba(16, 52, 37, .12); padding-bottom:14px; margin-bottom:14px;">
        <div>
            <h2 style="margin:0;">Vale de salida {{ $folio }}</h2>
            <p style="margin:6px 0 0; color:#6d8178; font-weight:700;">{{ $exit->costCenter?->name }} · {{ $exit->exit_date?->format('d/m/Y H:i') }}</p>
        </div>
        <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap;">
            @if($lines->contains('status', 'en_curso'))
                <form method="POST" action="{{ route('warehouse.exits.delivered', $folio) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-success" type="submit"><i class="bi bi-check2-circle"></i> Marcar entregado</button>
                </form>
            @else
                <span class="badge text-bg-success" style="align-self:center;">Entregado</span>
            @endif
            <button class="btn btn-primary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir vale</button>
        </div>
    </div>

    <div class="grid grid-3" style="gap:10px;">
        <div><small style="color:#6d8178; font-weight:800;">Solicitante</small><div style="font-weight:800;">{{ $exit->responsible }}</div></div>
        <div><small style="color:#6d8178; font-weight:800;">Departamento</small><div style="font-weight:800;">{{ $exit->department ?: '—' }}</div></div>
        <div><small style="color:#6d8178; font-weight:800;">Destino</small><div style="font-weight:800;">{{ $exit->destination }}</div></div>
        <div><small style="color:#6d8178; font-weight:800;">Cuenta / Subcuenta</small><div style="font-weight:800;">{{ $exit->account ?: '—' }}{{ $exit->subaccount ? ' / '.$exit->subaccount : '' }}</div></div>
        <div><small style="color:#6d8178; font-weight:800;">Equipo</small><div style="font-weight:800;">{{ $exit->equipment ?: 'No aplica' }}</div></div>
        <div><small style="color:#6d8178; font-weight:800;">Turno</small><div style="font-weight:800;">{{ $exit->shift ?: '—' }}</div></div>
    </div>

    <table class="table" style="width:100%; margin-top:16px;">
        <thead><tr><th>#</th><th>Clave</th><th>Material</th><th style="text-align:right;">Cantidad</th>@if($lines->sum('returns_sum_quantity') > 0)<th style="text-align:right;">Devuelto</th>@endif</tr></thead>
        <tbody>
            @foreach($lines as $line)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $line->part?->clave }}</td>
                    <td>{{ $line->part?->name }}{{ is_array($line->part?->characteristics) && $line->part->characteristics ? ' ('.implode(', ', $line->part->characteristics).')' : '' }}</td>
                    <td style="text-align:right;">{{ rtrim(rtrim(number_format((float) $line->quantity, 2), '0'), '.') }} {{ $line->part?->unit }}</td>
                    @if($lines->sum('returns_sum_quantity') > 0)<td style="text-align:right;">{{ rtrim(rtrim(number_format((float) $line->returns_sum_quantity, 2), '0'), '.') ?: '—' }}</td>@endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($exit->notes)<p><strong>Observaciones:</strong> {{ $exit->notes }}</p>@endif
    <p style="color:#6d8178;">Despachó: {{ $exit->registeredBy?->name ?? $exit->registered_by_username }} · Se lo lleva: {{ $exit->carried_by }}</p>

    <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:28px; margin-top:58px;">
        <div style="border-top:1px solid #203129; padding-top:8px; text-align:center; font-weight:800;">Entrega</div>
        <div style="border-top:1px solid #203129; padding-top:8px; text-align:center; font-weight:800;">Recibe</div>
    </div>

    @if(auth()->user()->canPerform('almacen', 'entradas') && $lines->contains(fn ($l) => (float) $l->quantity > (float) $l->returns_sum_quantity))
        <details class="no-print" style="margin-top:24px;" @if($errors->has('quantities') || $errors->has('reason')) open @endif>
            <summary class="btn btn-secondary"><i class="bi bi-arrow-counterclockwise"></i> Registrar devolución al almacén</summary>
            <form method="POST" action="{{ route('warehouse.exits.return', $folio) }}" style="margin-top:12px;">
                @csrf
                @if($errors->has('quantities') || $errors->has('reason'))<div class="alert alert-danger">{{ $errors->first('quantities') ?: $errors->first('reason') }}</div>@endif
                <table class="table" style="width:100%;">
                    <thead><tr><th>Material</th><th style="text-align:right;">Puede regresar</th><th style="width:160px;">Cantidad que regresa</th></tr></thead>
                    <tbody>
                        @foreach($lines as $line)
                            @php($pending = round((float) $line->quantity - (float) $line->returns_sum_quantity, 2))
                            @if($pending > 0)
                                <tr>
                                    <td>{{ $line->part?->name }}</td>
                                    <td style="text-align:right;">{{ rtrim(rtrim(number_format($pending, 2), '0'), '.') }} {{ $line->part?->unit }}</td>
                                    <td><input type="number" name="quantities[{{ $line->id }}]" min="0" max="{{ $pending }}" step="0.01" value="{{ old('quantities.'.$line->id) }}"></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
                <label for="return-reason">Motivo</label>
                <input id="return-reason" name="reason" required maxlength="500" value="{{ old('reason') }}" placeholder="Ejemplo: sobró material, vale capturado por error">
                <button class="btn btn-primary" type="submit" style="margin-top:10px;">Regresar al inventario</button>
            </form>
        </details>
    @endif

    <div class="no-print" style="margin-top:24px; display:flex; gap:10px; flex-wrap:wrap;">
        <a class="btn btn-primary" href="{{ route('warehouse.exits.create', ['cost_center_id' => $exit->cost_center_id]) }}">Nuevo vale</a>
        <a class="btn btn-secondary" href="{{ route('warehouse.movements', ['cost_center_id' => $exit->cost_center_id]) }}">Volver a entradas y salidas</a>
    </div>
</div>

<style>
@media print {
    .app-navbar, .app-footer, .no-print { display: none !important; }
    body::before, body::after { display: none !important; }
    main, .card { margin: 0 !important; box-shadow: none !important; border: 0 !important; }
}
</style>
@endsection
