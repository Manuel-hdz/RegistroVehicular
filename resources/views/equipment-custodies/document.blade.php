<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resguardo de equipo {{ $custody->folio() }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 10pt; background: #f3f4f6; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; text-align: center; }
        .sheet { max-width: 190mm; margin: 6mm auto; background: #fff; padding: 8mm; box-sizing: border-box; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #2f7a3a; padding-bottom: 3mm; margin-bottom: 4mm; }
        .head img { height: 16mm; }
        .head strong { font-size: 11pt; letter-spacing: .05em; color: #2f7a3a; }
        h1 { font-size: 13pt; text-align: center; margin: 0 0 3mm; letter-spacing: .06em; }
        h2 { font-size: 10pt; margin: 5mm 0 2mm; background: #eef5ef; padding: 1.5mm 2mm; }
        .meta { display: flex; justify-content: space-between; margin-bottom: 2mm; }
        .grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 2mm 6mm; }
        .grid span { color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
        th { background: #f1f5f1; font-size: 8.5pt; }
        ol { margin: 2mm 0; padding-left: 6mm; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 12mm; margin-top: 10mm; text-align: center; font-size: 9pt; }
        .signs .box { height: 24mm; display: flex; align-items: flex-end; justify-content: center; }
        .signs .box img { max-height: 24mm; max-width: 100%; }
        .signs .line { border-top: 1px solid #111; padding-top: 1mm; }
        .foot { margin-top: 8mm; border-top: 1px solid #ccc; padding-top: 2mm; font-size: 8pt; color: #555; text-align: center; }
        .sign-panel { max-width: 190mm; margin: 0 auto 8mm; background: #fff; padding: 6mm 8mm; box-sizing: border-box; border-top: 4px solid #2f7a3a; }
        .pad { width: 100%; height: 180px; border: 1px dashed #777; border-radius: 6px; touch-action: none; background: #fff; display: block; }
        .btn { padding: 10px 18px; border: 0; border-radius: 6px; background: #2f7a3a; color: #fff; font-size: 11pt; cursor: pointer; }
        .btn.light { background: #e5e7eb; color: #111; }
        .alert { padding: 3mm; border-radius: 4px; margin-bottom: 3mm; }
        .ok { background: #dcfce7; } .err { background: #fee2e2; }
        @media print { body { background: #fff; } .toolbar, .sign-panel { display: none; } .sheet { margin: 0 auto; padding: 0; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" class="btn light" onclick="window.print()">Imprimir</button></div>
    @if(session('status'))<div class="sheet alert ok" style="margin-bottom:0;">{{ session('status') }}</div>@endif
    <div class="sheet">
        <div class="head">
            <img src="@publicAsset('images/logo_marca_oscuro.png')" alt="MARCA Shotcrete">
            <strong>SISTEMAS Y LAMPISTERÍA</strong>
        </div>
        <h1>RESGUARDO DE EQUIPO</h1>
        <div class="meta">
            <div>No. de Resguardo: <b>{{ $custody->folio() }}</b></div>
            <div>Fecha: <b>{{ $custody->assigned_at?->format('d / m / Y') }}</b></div>
        </div>

        <h2>DATOS DEL RESPONSABLE</h2>
        <div class="grid">
            <div><span>Nombre completo:</span> {{ $custody->responsible }}</div>
            <div><span>Puesto:</span> {{ $custody->position ?: '—' }}</div>
            <div><span>Departamento:</span> {{ $custody->department ?: '—' }}</div>
            <div><span>No. de empleado:</span> {{ $custody->employee_number ?: '—' }}</div>
        </div>

        <h2>DESCRIPCIÓN DEL EQUIPO RESGUARDADO</h2>
        <table>
            <thead><tr><th>No.</th><th>Tipo de equipo</th><th>Marca</th><th>Modelo</th><th>No. de serie</th><th>Estado físico</th></tr></thead>
            <tbody><tr>
                <td>1</td>
                <td>{{ \App\Models\EquipmentCustody::TYPE_SINGULAR[$custody->equipment_type] ?? $custody->equipment_type }}</td>
                <td>{{ $custody->brand }}</td>
                <td>{{ $custody->model }}</td>
                <td>{{ $custody->serial_number }}</td>
                <td>{{ $custody->physical_condition ?: '—' }}</td>
            </tr></tbody>
        </table>
        <p><span style="color:#555;">Accesorios incluidos (si aplica):</span> {{ $custody->accessories ?: 'Ninguno' }}</p>

        <h2>CONDICIONES DEL RESGUARDO</h2>
        <p>El equipo descrito anteriormente se entrega en calidad de resguardo, quedando bajo la responsabilidad del colaborador mencionado, quien se compromete a:</p>
        <ol>
            <li>Utilizar el equipo exclusivamente para actividades laborales.</li>
            <li>Conservar el equipo en buen estado físico y funcional.</li>
            <li>No prestar, transferir o modificar el equipo sin autorización por escrito del área correspondiente.</li>
            <li>Reportar de inmediato cualquier falla, daño, pérdida o robo.</li>
            <li>Devolver el equipo cuando sea requerido o al término de la relación laboral.</li>
        </ol>
        <p>El presente resguardo no certifica el correcto funcionamiento del equipo, únicamente acredita la entrega física del mismo.</p>

        <h2>OBSERVACIONES</h2>
        <p style="min-height:8mm;">{{ $custody->observations ?: '' }}</p>

        <div class="signs">
            <div>
                <div class="box">@if($img = \App\Models\EquipmentCustody::signatureDataUri($custody->systems_signature_path))<img src="{{ $img }}" alt="Firma sistemas">@endif</div>
                <div class="line">FIRMA ENCARGADO DE SISTEMAS<br>{{ $custody->registered_by_username }}</div>
            </div>
            <div>
                <div class="box">@if($img = \App\Models\EquipmentCustody::signatureDataUri($custody->signature_path))<img src="{{ $img }}" alt="Firma responsable">@endif</div>
                <div class="line">FIRMA DE RESPONSABLE<br>{{ $custody->responsible }}</div>
            </div>
        </div>
        @if($custody->signed_at)
            <p style="font-size:8pt; color:#555; text-align:center; margin-top:4mm;">Firmado electrónicamente el {{ $custody->signed_at->format('d/m/Y H:i') }} desde la dirección {{ $custody->signed_ip }}.</p>
        @endif
        <div class="foot">sistemas@clfmarca.com · www.clfmarca.com · 493-113-8853</div>
    </div>

    @if($signing)
        <form class="sign-panel" method="POST" action="{{ route('equipment-custodies.sign.store', $custody->sign_token) }}" id="signForm">
            @csrf
            @if($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
            <p style="margin-top:0;"><b>Firma del responsable.</b> Dibuja tu firma con el dedo o el mouse dentro del recuadro.</p>
            <canvas class="pad" data-sign-pad></canvas>
            <input type="hidden" name="signature" data-sign-value data-required>
            <p><label><input type="checkbox" name="accept" value="1" required> Recibí el equipo descrito y acepto las condiciones del resguardo.</label></p>
            <button type="button" class="btn light" data-sign-clear>Borrar firma</button>
            <button type="submit" class="btn">Firmar resguardo</button>
        </form>
        @include('equipment-custodies.partials.sign-pad-script')
    @endif
</body>
</html>
