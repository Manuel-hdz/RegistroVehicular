@php($a = $authorization)
@php($link = $a->signed_at ? route('projects.show', $a->project) : route('projects.authorize', $a->sign_token))
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Autorización {{ $a->folio() }}</title></head>
<body style="font-family:Arial, Helvetica, sans-serif; color:#1f2937; line-height:1.45; margin:0; padding:24px; background:#f8fafc;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
        <tr><td style="padding:20px;">
            <h2 style="margin:0 0 12px; font-size:20px; color:#065f46;">Autorización {{ $a->folio() }}{{ $a->decision ? ': '.$a->decision : '' }}</h2>
            @if($a->signed_at)
                <p style="margin:0 0 12px;"><strong>{{ $a->signer_name }}</strong> resolvió la solicitud «{{ $a->field('Concepto') }}» el {{ $a->signed_at->format('d/m/Y H:i') }}. El formato firmado va adjunto.</p>
                @if($a->observations)<p style="margin:0 0 12px; white-space:pre-line;"><strong>Observaciones:</strong> {{ $a->observations }}</p>@endif
            @else
                <p style="margin:0 0 12px;"><strong>{{ $a->field('Nombre') }}</strong> solicita tu autorización. Revisa la solicitud y firma en línea si la autorizas o la rechazas; {{ $a->justification_path ? 'el formato original y la justificación completa van adjuntos' : 'el formato original va adjunto' }}.</p>
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse; margin-bottom:16px;">
                    @foreach(['Concepto', 'Proveedor', 'Periodo', 'Costo total', 'Justificación'] as $label)
                        @if($value = $a->field($label))
                            <tr>
                                <td style="padding:8px 8px 8px 0; border-bottom:1px solid #e5e7eb; width:28%; color:#6b7280; vertical-align:top;">{{ $label }}</td>
                                <td style="padding:8px 0; border-bottom:1px solid #e5e7eb; white-space:pre-line;">{{ $value }}</td>
                            </tr>
                        @endif
                    @endforeach
                </table>
            @endif
            <p style="margin:0 0 16px; text-align:center;">
                <a href="{{ $link }}" style="display:inline-block; background:#2f7a3a; color:#ffffff; padding:12px 22px; border-radius:6px; text-decoration:none; font-weight:bold;">{{ $a->signed_at ? 'Ver el proyecto' : 'Revisar y firmar' }}</a>
            </p>
            <p style="margin:0; color:#6b7280; font-size:13px;">Si el botón no funciona, copia este enlace en tu navegador:<br>{{ $link }}
                @if(! $a->signed_at)<br><br>El enlace es personal: quien lo tenga puede firmar. No reenvíes este correo.@endif</p>
        </td></tr>
    </table>
</body>
</html>
