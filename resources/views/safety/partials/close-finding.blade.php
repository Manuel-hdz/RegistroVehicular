<form method="POST" action="{{ route('safety.findings.close', $f) }}" enctype="multipart/form-data" style="display:flex; gap:6px; align-items:flex-start;">
    @csrf @method('PATCH')
    <div>
    <textarea name="correction" rows="2" maxlength="2000" aria-label="Corrección" placeholder="Cómo se corrigió" required>{{ $f->correction }}</textarea>
    <input type="file" name="correction_photo" accept="image/*" class="js-photo-resize" aria-label="Foto de la corrección" title="Foto de la corrección (opcional)" style="margin-top:4px;">
    </div>
    <button class="btn btn-sm btn-primary" type="submit" title="Cerrar anomalía" aria-label="Cerrar anomalía"><i class="bi bi-check2"></i></button>
</form>
@include('partials.photo-resize-script')
