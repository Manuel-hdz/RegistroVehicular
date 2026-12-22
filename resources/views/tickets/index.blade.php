@extends('layouts.app')

@section('content')
<div class="card" style="margin-bottom:16px;">
    <div class="page-head"><div><h2>Soporte de Sistemas</h2><p>Reporta una falla o pide algo a Sistemas y sigue aquí su atención.</p></div></div>
    <details class="panel-soft" @if($errors->any() || $tickets->isEmpty()) open @endif>
        <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-plus-square"></i> Nuevo ticket</summary>
        <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" style="margin-top:12px;">
            @csrf
            <div class="form-grid">
                <div>
                    <label for="category">¿Qué necesitas? *</label>
                    <select id="category" name="category" required>
                        <option value="">Seleccione…</option>
                        @foreach(\App\Models\ItService::TICKET_CATEGORIES as $value => $label)<option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label for="cost_center">Unidad *</label>
                    <select id="cost_center" name="cost_center" required>
                        <option value="">Seleccione…</option>
                        @foreach(\App\Models\ItService::TICKET_CENTERS as $o)<option @selected(old('cost_center', $lastCenter) === $o)>{{ $o }}</option>@endforeach
                    </select>
                </div>
                <div><label for="asset">Equipo</label><input id="asset" name="asset" maxlength="120" value="{{ old('asset') }}" placeholder="Laptop de Almacén, impresora de RH…"></div>
                <div style="grid-column:1 / -1;"><label for="request">¿Qué pasa? *</label><input id="request" name="request" maxlength="255" value="{{ old('request') }}" placeholder="La impresora no imprime desde la mañana" required></div>
                <div style="grid-column:1 / -1;"><label for="description">Detalles</label><textarea id="description" name="description" rows="3" maxlength="5000" placeholder="Qué mensaje aparece, qué intentaste, dónde estás y a qué teléfono te marcamos. No escribas contraseñas.">{{ old('description') }}</textarea></div>
                <div><label for="attachment">Foto o PDF (hasta 10 MB)</label><input type="file" id="attachment" name="attachment" class="js-photo-resize" accept="image/jpeg,image/png,image/webp,application/pdf"></div>
            </div>
            <label class="check-inline" style="margin-top:12px;"><input type="checkbox" name="urgent" value="1" @checked(old('urgent'))> <span>Es urgente: no puedo trabajar</span></label>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar a Sistemas</button></div>
        </form>
    </details>
</div>

<div class="card">
    <h3 class="section-title"><i class="bi bi-ticket-perforated"></i> Mis tickets</h3>
    <div class="table-responsive">
        <table class="table table-sm align-middle" style="width:100%">
            <thead><tr><th>Folio</th><th>Fecha</th><th>Problema</th><th>Estado</th></tr></thead>
            <tbody>
                @forelse($tickets as $t)
                    <tr>
                        <td><a href="{{ route('tickets.show', $t) }}">{{ $t->folio }}</a></td>
                        <td>{{ $t->reported_on->format('d/m/Y') }}</td>
                        <td><a href="{{ route('tickets.show', $t) }}">{{ $t->request }}</a> @if($t->requester_unread)<span class="pill pill-info">Novedad</span>@endif</td>
                        <td>@include('tickets.status', ['status' => $t->status])</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty-row">Aún no has enviado tickets.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $tickets->links() }}</div>
</div>
@include('partials.photo-resize-script')
@endsection
