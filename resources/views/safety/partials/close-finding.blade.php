<form method="POST" action="{{ route('safety.findings.close', $f) }}" style="display:flex; gap:6px; align-items:flex-start;">
    @csrf @method('PATCH')
    <textarea name="correction" rows="2" maxlength="2000" aria-label="Corrección" placeholder="Cómo se corrigió" required>{{ $f->correction }}</textarea>
    <button class="btn btn-sm btn-primary" type="submit" title="Cerrar anomalía" aria-label="Cerrar anomalía"><i class="bi bi-check2"></i></button>
</form>
