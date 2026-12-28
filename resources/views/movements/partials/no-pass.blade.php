{{-- Material sin pase: al marcar la casilla se pide qué material es; sin marcar, el campo no se envía. --}}
<div style="grid-column: 1/-1;">
    <label class="inspection-opt" style="max-width:420px;"><input type="checkbox" id="no_pass" name="no_pass" value="1" aria-controls="no_pass_detail" @checked(old('no_pass'))> Sale material sin pase de salida</label>
    <div id="no_pass_detail" style="margin-top:8px;" @if(! old('no_pass')) hidden @endif>
        <label for="material_without_pass">¿Qué material sale? *</label>
        <input id="material_without_pass" type="text" name="material_without_pass" value="{{ old('material_without_pass') }}" maxlength="255" required @disabled(! old('no_pass')) placeholder="Ej. 2 tambos de aditivo, 1 bomba">
        <small class="form-hint">Al guardar la salida se avisa por correo a los responsables.</small>
    </div>
</div>
@push('scripts')
<script>
    document.getElementById('no_pass').addEventListener('change', function () {
        var input = document.getElementById('material_without_pass');
        document.getElementById('no_pass_detail').hidden = !this.checked;
        input.disabled = !this.checked;
        if (this.checked) { input.focus(); }
    });
</script>
@endpush
