{{-- Firmas del vale. $exit: salida; $action: ruta que registra la entrega con la firma de quien recibe. --}}
<div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:28px; margin-top:16px; align-items:end;">
    <div style="border-top:1px solid #203129; padding-top:8px; text-align:center; font-weight:800; align-self:end;">Entrega<br><small>&nbsp;</small></div>
    <div>
        <div style="height:80px; display:flex; align-items:flex-end; justify-content:center;">
            @if($signature = \App\Support\Signature::dataUri($exit->receiver_signature_path))
                <img src="{{ $signature }}" alt="Firma de quien recibe" style="max-height:80px; max-width:100%;">
            @endif
        </div>
        <div style="border-top:1px solid #203129; padding-top:8px; text-align:center; font-weight:800;">Recibe<br><small>{!! $exit->receiver_signed_at ? e($exit->received_by.' · '.$exit->receiver_signed_at->format('d/m/Y H:i')) : '&nbsp;' !!}</small></div>
    </div>
</div>

@if(! $exit->receiver_signed_at && auth()->user()->canPerform('almacen', 'salidas'))
    <details class="no-print" style="margin-top:24px;" @if($errors->has('signature') || $errors->has('received_by')) open @endif>
        <summary class="btn btn-primary"><i class="bi bi-pen"></i> Firmar de recibido</summary>
        <form method="POST" action="{{ $action }}" style="margin-top:12px;">
            @csrf @method('PATCH')
            <input type="hidden" name="signing" value="1">
            @if($errors->has('signature') || $errors->has('received_by'))<div class="alert alert-danger">{{ $errors->first('signature') ?: $errors->first('received_by') }}</div>@endif
            <label for="received-by">Nombre de quien recibe</label>
            <input id="received-by" name="received_by" required maxlength="180" value="{{ old('received_by', $exit->carried_by ?: $exit->responsible) }}">
            <p style="margin:10px 0 6px;">Firma con el dedo o el mouse dentro del recuadro. Al guardar, el vale queda como entregado.</p>
            <canvas data-sign-pad aria-label="Recuadro para firmar" style="width:100%; max-width:480px; height:170px; border:1px dashed #94a3b8; border-radius:6px; touch-action:none; display:block; background:#fff;"></canvas>
            <input type="hidden" name="signature" data-sign-value data-required>
            <div style="display:flex; gap:8px; margin-top:10px;">
                <button class="btn btn-secondary" type="button" data-sign-clear>Borrar firma</button>
                <button class="btn btn-primary" type="submit">Guardar firma</button>
            </div>
        </form>
    </details>
    @push('scripts')
        @include('equipment-custodies.partials.sign-pad-script')
    @endpush
@endif
