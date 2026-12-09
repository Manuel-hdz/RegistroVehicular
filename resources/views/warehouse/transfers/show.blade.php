@extends('layouts.app')

@section('content')
@php($fmt = fn ($n) => $n === null ? '—' : rtrim(rtrim(number_format((float) $n, 2), '0'), '.'))
<div class="card">
    <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:flex-start;">
        <div>
            <h2 style="margin:0 0 6px;">Traspaso {{ $transfer->folio }} · {{ $transfer->status_label }}</h2>
            <p style="margin:0; color:#4b5563;">
                De <strong>{{ $transfer->origin->name }}</strong> a <strong>{{ $transfer->destination->name }}</strong>
                · Enviado {{ $transfer->sent_at->format('d/m/Y H:i') }} por {{ $transfer->sentBy?->name }}
                @if($transfer->carried_by) · Lo lleva {{ $transfer->carried_by }} @endif
            </p>
            @if($transfer->received_at)
                <p style="margin:4px 0 0; color:#4b5563;">Recibido {{ $transfer->received_at->format('d/m/Y H:i') }} por {{ $transfer->receivedBy?->name }}{{ $transfer->entry ? ' · Entrada '.$transfer->entry->entry_key : '' }}</p>
            @endif
            @if($transfer->notes)<p style="margin:4px 0 0;">Observaciones: {{ $transfer->notes }}</p>@endif
            @if($transfer->receipt_notes)<p style="margin:4px 0 0;">Al recibir: {{ $transfer->receipt_notes }}</p>@endif
            @if($transfer->cancellation_reason)<p style="margin:4px 0 0; color:#b91c1c;">Cancelado: {{ $transfer->cancellation_reason }}</p>@endif
        </div>
        <div class="no-print" style="display:flex; gap:8px;">
            <button class="btn btn-secondary" type="button" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
            <a class="btn btn-secondary" href="{{ route('warehouse.transfers.index') }}">Volver</a>
        </div>
    </div>


    @if($canReceive)
        <form method="POST" action="{{ route('warehouse.transfers.receive', $transfer) }}" style="margin-top:14px;">
            @csrf @method('PATCH')
    @endif
    <div class="table-responsive" style="margin-top:14px;">
        <table class="table align-middle" style="width:100%;">
            <thead>
                <tr>
                    <th>Clave</th><th>Material</th><th style="text-align:right;">Enviado</th>
                    <th style="{{ $canReceive ? 'width:140px;' : 'text-align:right;' }}">Recibido</th>
                    <th>{{ $canReceive ? 'Ubicación en destino' : 'Ubicación' }}</th>
                    @unless($canReceive)<th style="text-align:right;">Diferencia</th>@endunless
                </tr>
            </thead>
            <tbody>
                @foreach($transfer->items as $item)
                    <tr>
                        <td>{{ $item->part->clave }}</td>
                        <td>{{ $item->part->name }}{{ is_array($item->part->characteristics) && $item->part->characteristics ? ' ('.implode(', ', $item->part->characteristics).')' : '' }}</td>
                        <td style="text-align:right;">{{ $fmt($item->quantity_sent) }} {{ $item->part->unit }}</td>
                        @if($canReceive)
                            <td><input type="number" step="0.01" min="0" max="{{ $item->quantity_sent }}" name="items[{{ $item->id }}][quantity_received]" value="{{ old("items.{$item->id}.quantity_received", (float) $item->quantity_sent) }}" required></td>
                            <td>
                                <select name="items[{{ $item->id }}][warehouse_location_id]">
                                    <option value="">Sin ubicación</option>
                                    @foreach($locations as $location)
                                        <option value="{{ $location->id }}" @selected((int) old("items.{$item->id}.warehouse_location_id") === $location->id)>{{ $location->display_name ?? $location->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                        @else
                            <td style="text-align:right;">{{ $fmt($item->quantity_received) }}</td>
                            <td>{{ $item->location?->display_name ?? $item->location?->name }}</td>
                            <td style="text-align:right; {{ $item->difference > 0 ? 'color:#b91c1c; font-weight:700;' : '' }}">{{ $item->quantity_received === null ? '—' : $fmt($item->difference) }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @if($canReceive)
            <div class="grid grid-3">
                <div>
                    <label>Fecha y hora de recepción *</label>
                    <input type="datetime-local" name="received_at" value="{{ old('received_at', now()->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div style="grid-column: span 2;">
                    <label>Observaciones de recepción</label>
                    <input name="receipt_notes" value="{{ old('receipt_notes') }}" maxlength="1000" placeholder="Ej. llegó una pieza dañada">
                </div>
            </div>
            <button class="btn btn-primary" type="submit" style="margin-top:12px;"><i class="bi bi-box-arrow-in-down"></i> Recibir traspaso</button>
            <p class="warehouse-history-meta" style="margin-top:6px;">Si llega menos de lo enviado, el traspaso queda "Recibido con diferencia".</p>
        </form>
    @endif

    @if($canCancel)
        <form method="POST" action="{{ route('warehouse.transfers.cancel', $transfer) }}" class="no-print" style="margin-top:18px; display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end;" onsubmit="return confirm('¿Cancelar el traspaso? El material regresa al almacén de origen.');">
            @csrf @method('PATCH')
            <div style="flex:1; min-width:240px;">
                <label>Motivo de cancelación</label>
                <input name="cancellation_reason" required maxlength="500">
            </div>
            <button class="btn btn-outline-danger" type="submit">Cancelar traspaso</button>
        </form>
    @endif
</div>
@endsection
