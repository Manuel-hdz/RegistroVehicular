<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nombramiento · {{ $personnel->full_name }}</title>
    <style>
        @page { size: letter; margin: 20mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 11pt; line-height: 1.5; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 175mm; margin: 12mm auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #15803d; padding-bottom: 4mm; margin-bottom: 10mm; }
        .head strong { font-size: 13pt; display: block; }
        .head img { max-height: 18mm; }
        .date { text-align: right; margin-bottom: 10mm; }
        h1 { font-size: 14pt; text-align: center; letter-spacing: .08em; margin: 0 0 10mm; }
        .box { border: 1px solid #ccc; border-radius: 3mm; padding: 4mm 5mm; margin: 6mm 0; white-space: pre-line; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 20mm; margin-top: 30mm; text-align: center; font-size: 10pt; }
        .signs div { border-top: 1px solid #111; padding-top: 2mm; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div><strong>{{ $company['name'] }}</strong>{{ $company['address'] }}</div>
            @if($company['logo'])<img src="@publicAsset($company['logo'])" alt="">@endif
        </div>
        @php($months = [1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'])
        <p class="date">{{ $appointment->appointed_on->day }} de {{ $months[$appointment->appointed_on->month] }} de {{ $appointment->appointed_on->year }}</p>
        <h1>NOMBRAMIENTO</h1>
        <p><strong>{{ $personnel->full_name }}</strong><br>No. de empleado {{ $personnel->employee_number }}</p>
        <p>Por medio de la presente se le comunica que, a partir de esta fecha, ha sido nombrado(a) en el puesto de
            <strong>{{ $appointment->position }}</strong>@if($appointment->area) en el área de <strong>{{ rtrim($appointment->area, ".") }}</strong>@endif.</p>
        @if($appointment->objective)
            <p>Objetivo del puesto:</p>
            <div class="box">{{ $appointment->objective }}</div>
        @endif
        <p>Agradecemos su compromiso y le deseamos éxito en sus nuevas responsabilidades.</p>
        <div class="signs">
            <div>{{ $personnel->full_name }}<br>Recibí de conformidad</div>
            <div>Recursos Humanos<br>Nombre y firma</div>
        </div>
    </div>
</body>
</html>
