<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>{{ $title }}</title></head>
<body style="font-family:Arial, Helvetica, sans-serif; color:#1f2937; line-height:1.45; margin:0; padding:24px; background:#f8fafc;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
        <tr><td style="padding:20px;">
            <h2 style="margin:0 0 12px; font-size:20px; color:#065f46;">{{ $title }}</h2>
            <table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; font-size:14px;">
                @foreach($rows as $label => $value)
                    <tr style="border-top:1px solid #e5e7eb; vertical-align:top;">
                        <th style="text-align:left; width:150px; background:#f1f5f3;">{{ $label }}</th>
                        <td>{!! nl2br(e($value)) !!}</td>
                    </tr>
                @endforeach
            </table>
            @foreach($links as $label => $url)
                <p style="margin:14px 0 0;"><a href="{{ $url }}" style="color:#2f7a3a; font-weight:bold;">{{ $label }}</a></p>
            @endforeach
            <p style="margin:18px 0 0; font-size:12px; color:#6b7280;">Aviso automático del Sistema de Administración Integral. Los enlaces piden iniciar sesión.</p>
        </td></tr>
    </table>
</body>
</html>
