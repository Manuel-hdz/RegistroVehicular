<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resguardo de equipo {{ $custody->folio() }}</title>
    @include('equipment-custodies.partials.document-style')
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
                <div class="box">@if($img = \App\Support\Signature::dataUri($custody->systems_signature_path))<img src="{{ $img }}" alt="Firma sistemas">@endif</div>
                <div class="line">FIRMA ENCARGADO DE SISTEMAS<br>{{ $custody->registered_by_username }}</div>
            </div>
            <div>
                <div class="box">@if($img = \App\Support\Signature::dataUri($custody->signature_path))<img src="{{ $img }}" alt="Firma responsable">@endif</div>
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
