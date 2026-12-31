@php($i = $invitation)
@php($accepted = $i->status === \App\Models\UserInvitation::ACCEPTED)
@php($rejected = $i->status === \App\Models\UserInvitation::REJECTED)
@php($link = $accepted ? route('login') : route('registration.form', $i->token))
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Sistema de Administración Integral</title></head>
<body style="font-family:Arial, Helvetica, sans-serif; color:#1f2937; line-height:1.45; margin:0; padding:24px; background:#f8fafc;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
        <tr><td style="padding:20px;">
            <h2 style="margin:0 0 12px; font-size:20px; color:#065f46;">Sistema de Administración Integral</h2>
            @if($accepted)
                <p style="margin:0 0 16px;">Hola, {{ $i->name }}. Tu cuenta ya está lista. Entra con el usuario <strong>{{ $i->username }}</strong> y la contraseña que elegiste al registrarte.</p>
            @elseif($rejected)
                <p style="margin:0 0 16px;">Hola, {{ $i->name }}. Tu solicitud de cuenta no fue aceptada.</p>
                @if($i->rejection_reason)<p style="margin:0 0 16px; white-space:pre-line;"><strong>Motivo:</strong> {{ $i->rejection_reason }}</p>@endif
                <p style="margin:0;">Si tienes dudas, comunícate con el área de Sistemas.</p>
            @else
                <p style="margin:0 0 12px;">Concreto Lanzado de Fresnillo MARCA te invita a registrarte. Llena el formulario con tu nombre, usuario, centro de costos, departamento y una contraseña.</p>
                <p style="margin:0 0 16px;">Sistemas revisará tu solicitud y te avisará a este correo cuando puedas entrar.</p>
            @endif
            @unless($rejected)
                <p style="margin:0 0 16px; text-align:center;">
                    <a href="{{ $link }}" style="display:inline-block; background:#2f7a3a; color:#ffffff; padding:12px 22px; border-radius:6px; text-decoration:none; font-weight:bold;">{{ $accepted ? 'Iniciar sesión' : 'Registrarme' }}</a>
                </p>
                <p style="margin:0; color:#6b7280; font-size:13px;">Si el botón no funciona, copia este enlace en tu navegador:<br>{{ $link }}
                    @unless($accepted)<br><br>El enlace es personal y vence el {{ $i->expires_at->format('d/m/Y') }}. No reenvíes este correo.@endunless</p>
            @endunless
        </td></tr>
    </table>
</body>
</html>
