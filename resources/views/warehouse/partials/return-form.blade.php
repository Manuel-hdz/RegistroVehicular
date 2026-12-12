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
