<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><title>Resguardo firmado</title></head>
<body style="font-family:Arial, Helvetica, sans-serif; color:#1f2937; line-height:1.45; margin:0; padding:24px; background:#f8fafc;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e5e7eb; border-radius:8px;">
        <tr><td style="padding:20px;">
            <h2 style="margin:0 0 12px; font-size:20px; color:#065f46;">Resguardo No. {{ $equipmentCustody->folio() }} firmado</h2>
            <p style="margin:0 0 12px;">
                <strong>{{ $equipmentCustody->responsible }}</strong> firmó el resguardo de
                {{ \App\Models\EquipmentCustody::TYPE_SINGULAR[$equipmentCustody->equipment_type] ?? $equipmentCustody->equipment_type }}
                {{ $equipmentCustody->brand }} {{ $equipmentCustody->model }} (serie {{ $equipmentCustody->serial_number }})
                el {{ $equipmentCustody->signed_at?->format('d/m/Y H:i') }}.
            </p>
            <p style="margin:0 0 16px;">El formato firmado va adjunto y queda registrado en el sistema.</p>
            <p style="margin:0; text-align:center;">
                <a href="{{ route('equipment-custodies.document', $equipmentCustody) }}" style="display:inline-block; background:#2f7a3a; color:#ffffff; padding:12px 22px; border-radius:6px; text-decoration:none; font-weight:bold;">Ver resguardo firmado</a>
            </p>
        </td></tr>
    </table>
</body>
</html>
