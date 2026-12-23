@foreach($project->authorizations as $a)
    <div class="panel-soft" style="margin-bottom:16px;">
        <h3 class="section-title"><i class="bi bi-pen"></i> Autorización {{ $a->folio() }}</h3>
        <p>
            @if($a->signed_at)
                <strong>{{ $a->decision }}</strong> por {{ $a->signer_name }} ({{ $a->approver_email }}) el {{ $a->signed_at->format('d/m/Y H:i') }}.
            @elseif($a->sent_at)
                Pendiente de firma: enviada a {{ $a->approver_email }} el {{ $a->sent_at->format('d/m/Y H:i') }}.
            @else
                <strong>El correo a {{ $a->approver_email }} no se pudo enviar.</strong> Revísalo y reenvíalo.
            @endif
        </p>
        @if($a->observations)<p style="white-space:pre-line;">Observaciones: {{ $a->observations }}</p>@endif
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a class="btn btn-secondary" style="width:auto;" target="_blank" href="{{ route('projects.authorizations.document', [$project, $a]) }}">{{ $a->signed_at ? 'Ver formato firmado' : 'Ver solicitud' }}</a>
            <a class="btn btn-secondary" style="width:auto;" href="{{ route('projects.authorizations.format', [$project, $a]) }}">Descargar Word original</a>
            @if($a->justification_path)<a class="btn btn-secondary" style="width:auto;" href="{{ route('projects.authorizations.justification', [$project, $a]) }}">Descargar justificación</a>@endif
        </div>
        @if($canEdit && ! $a->signed_at)
            <form method="POST" action="{{ route('projects.authorizations.resend', [$project, $a]) }}" enctype="multipart/form-data" style="display:flex; gap:8px; flex-wrap:wrap; align-items:end; margin-top:12px;">
                @csrf
                <div style="flex:1; min-width:220px;"><label for="resend_email">Correo de quien autoriza</label><input type="email" id="resend_email" name="approver_email" maxlength="190" value="{{ old('approver_email', $a->approver_email) }}" required></div>
                <div style="flex:1; min-width:220px;"><label for="resend_justification">{{ $a->justification_path ? 'Cambiar justificación' : 'Agregar justificación' }} (opcional)</label><input type="file" id="resend_justification" name="justification" accept=".docx,.pdf"></div>
                <button class="btn btn-secondary" type="submit" style="width:auto;">Reenviar</button>
            </form>
        @endif
    </div>
@endforeach
@if($canEdit && $project->status === \App\Models\Project::REJECTED)
    <details class="panel-soft" style="margin-bottom:16px;" @if($errors->hasAny(['format', 'justification'])) open @endif>
        <summary style="cursor:pointer; font-weight:600;"><i class="bi bi-file-earmark-word"></i> Cargar formato corregido</summary>
        @include('projects.format-form', ['action' => route('projects.format.update', $project)])
    </details>
@endif
