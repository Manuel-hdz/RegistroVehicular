@extends('layouts.app')

@section('content')
<div class="card" style="margin-bottom:16px;">
    <div class="page-head"><div><h2>{{ $medicine->name }}</h2><p>{{ \App\Models\Medicine::KINDS[$medicine->kind] }} · mínimo {{ $medicine->min_stock }} {{ $medicine->unit }}</p></div><a class="btn btn-secondary" href="{{ route('clinic.medicines.index') }}" style="width:auto;"><i class="bi bi-arrow-left"></i> Medicamentos</a></div>
    <div class="table-responsive">
        <table class="table align-middle" style="width:100%">
            <thead><tr><th>Lote</th><th>Caducidad</th><th style="text-align:right;">Existencia</th>@if($canEdit)<th>Ajustar a lo contado</th>@endif</tr></thead>
            <tbody>
                @forelse($batches as $b)
                    @php($expires = $b->expires_on ? \Illuminate\Support\Carbon::parse($b->expires_on) : null)
                    <tr>
                        <td>{{ $b->lot ?? '—' }}</td>
                        <td>{{ $expires?->format('d/m/Y') ?? '—' }} @if($expires?->lt(today()))<span class="pill pill-danger">Caducado</span>@elseif($expires?->lte(today()->addDays(\App\Models\Medicine::EXPIRY_WARNING_DAYS)))<span class="pill pill-warn">Por caducar</span>@endif</td>
                        <td style="text-align:right;">{{ $b->quantity }} {{ $medicine->unit }}</td>
                        @if($canEdit)<td><form method="POST" action="{{ route('clinic.medicines.adjust', $b) }}" style="display:flex; gap:6px; flex-wrap:wrap;">@csrf @method('PATCH')
                            <input type="number" min="0" name="counted" value="{{ $b->quantity }}" aria-label="Existencia contada" style="width:90px;" required><input name="note" maxlength="250" placeholder="Motivo" aria-label="Motivo" style="width:180px;" required><button class="btn btn-sm btn-secondary" type="submit" style="width:auto;">Ajustar</button></form></td>@endif
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin existencia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@if($canEdit)
    <div class="card" style="margin-bottom:16px;">
        <h3 class="section-title"><i class="bi bi-box-arrow-in-down"></i> Registrar entrada</h3>
        <form method="POST" action="{{ route('clinic.medicines.entry', $medicine) }}">
            @csrf
            <div class="form-grid">
                <div><label for="quantity">Cantidad ({{ $medicine->unit }}) *</label><input type="number" min="1" id="quantity" name="quantity" value="{{ old('quantity') }}" required></div>
                <div><label for="lot">Lote</label><input id="lot" name="lot" value="{{ old('lot') }}" maxlength="60"></div>
                <div><label for="expires_on">Caducidad{{ $medicine->kind === 'medicamento' ? ' *' : '' }}</label><input type="date" id="expires_on" name="expires_on" value="{{ old('expires_on') }}" @required($medicine->kind === 'medicamento')></div>
                <div><label for="entry_note">Nota</label><input id="entry_note" name="note" maxlength="250" placeholder="Ej. factura o requisición"></div>
            </div>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Registrar entrada</button></div>
        </form>
        <details><summary style="cursor:pointer; font-weight:600;">Editar datos</summary>
            <form method="POST" action="{{ route('clinic.medicines.update', $medicine) }}" style="margin-top:12px;">
                @csrf @method('PUT')
                <div class="form-grid">@include('clinic.medicines.fields')<div><label class="check-inline"><input type="checkbox" name="active" value="1" @checked($medicine->active)> Activo</label></div></div>
                <div class="form-actions"><button class="btn btn-secondary" type="submit">Guardar cambios</button></div>
            </form>
        </details>
    </div>
@endif
<div class="card">
    <h3 class="section-title"><i class="bi bi-clock-history"></i> Movimientos</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Fecha</th><th>Movimiento</th><th style="text-align:right;">Cantidad</th><th>Detalle</th></tr></thead>
            <tbody>
                @forelse($movements as $m)
                    <tr><td>{{ $m->created_at->format('d/m/Y H:i') }}</td><td>{{ \App\Models\MedicineMovement::TYPES[$m->type] }}</td><td style="text-align:right;">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td>@if($m->consultation)<a href="{{ route('clinic.consultations.show', $m->consultation) }}">{{ $m->consultation->folio }}</a> @endif{{ $m->note }}{{ $m->batch->lot ? ' · lote '.$m->batch->lot : '' }}<br><small class="text-muted">{{ $m->user?->name }}</small></td></tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Sin movimientos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $movements->links() }}</div>
</div>
@endsection
