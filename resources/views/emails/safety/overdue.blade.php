<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Pendientes de seguridad vencidos</title></head>
<body style="font-family:Arial, Helvetica, sans-serif; color:#1f2937; line-height:1.45; margin:0; padding:24px; background:#f8fafc;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:760px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
        <tr><td style="padding:20px;">
            <h2 style="margin:0 0 12px; font-size:20px; color:#065f46;">Pendientes de seguridad vencidos</h2>
            <p style="margin:0 0 16px;">Estos pendientes ya pasaron su fecha compromiso y siguen abiertos al {{ now()->format('d/m/Y') }}.</p>
            <table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse; font-size:14px;">
                <tr style="background:#f1f5f3; text-align:left;"><th>Folio</th><th>Área</th><th>Pendiente</th><th>Responsable</th><th>Venció</th></tr>
                @foreach($rows as $row)
                    <tr style="border-top:1px solid #e5e7eb; vertical-align:top;">
                        <td><a href="{{ $row['url'] }}" style="color:#2f7a3a;">{{ $row['folio'] }}</a></td>
                        <td>{{ $row['area'] ?? '—' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($row['text'], 200) }}</td>
                        <td>{{ $row['responsible'] ?? 'Sin responsable' }}</td>
                        <td style="white-space:nowrap; color:#b42318;">{{ $row['due_on']->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </table>
            <p style="margin:20px 0 0; text-align:center;">
                <a href="{{ route('safety.pending', ['vencidos' => 1]) }}" style="display:inline-block; background:#2f7a3a; color:#ffffff; padding:12px 22px; border-radius:6px; text-decoration:none; font-weight:bold;">Ver pendientes en el sistema</a>
            </p>
        </td></tr>
    </table>
</body>
</html>
