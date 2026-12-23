<form method="POST" action="{{ $action }}" enctype="multipart/form-data" style="margin-top:12px;">
    @csrf
    <div class="form-grid">
        <div><label for="format">Formato de autorización lleno (.docx) *</label><input type="file" id="format" name="format" accept=".docx" required></div>
        <div><label for="approver_email">Correo de quien autoriza *</label><input type="email" id="approver_email" name="approver_email" maxlength="190" value="{{ old('approver_email') }}" required></div>
    </div>
    <h4 style="margin:16px 0 8px;">Justificación</h4>
    <div><label for="justification">Documento de justificación (Word o PDF, hasta 1.5 MB, opcional)</label><input type="file" id="justification" name="justification" accept=".docx,.pdf"></div>
    <p><small>Va adjunto en el correo junto con el formato, para que quien autoriza lea el detalle: problema, costos, alternativas y plan.</small></p>
    <p><small>El nombre, la descripción y el responsable se toman del formato. A ese correo le llega un enlace para firmar si autoriza o rechaza; al enviar, el correo sale de inmediato.</small></p>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Cargar y enviar a firma</button></div>
</form>
