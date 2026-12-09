<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>DC-3 · {{ $training->name }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 9pt; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 190mm; margin: 8mm auto; page-break-after: always; }
        .sheet:last-child { page-break-after: auto; }
        h1 { font-size: 11pt; text-align: center; margin: 0 0 1mm; }
        h2 { font-size: 9.5pt; text-align: center; margin: 0 0 4mm; font-weight: normal; }
        .band { background: #111; color: #fff; font-weight: bold; text-align: center; padding: 1.2mm; margin-top: 3mm; font-size: 8.5pt; }
        table { width: 100%; border-collapse: collapse; }
        td { border: 1px solid #111; padding: 1mm 1.5mm; vertical-align: top; }
        .lbl { display: block; font-size: 7pt; color: #333; }
        .val { display: block; min-height: 4.5mm; font-size: 9.5pt; font-weight: bold; text-transform: uppercase; }
        .boxes span { display: inline-block; min-width: 4.2mm; border: 1px solid #111; text-align: center; margin-right: -1px; font-weight: bold; }
        .legal { font-size: 7.5pt; text-align: center; margin: 4mm 0 12mm; }
        .signs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8mm; text-align: center; font-size: 7.5pt; }
        .signs div { border-top: 1px solid #111; padding-top: 1mm; }
        .signs strong { display: block; font-size: 8.5pt; min-height: 4mm; text-transform: uppercase; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button> {{ $people->count() }} {{ $people->count() === 1 ? 'constancia' : 'constancias' }} · {{ $training->name }}</div>
    @php($boxes = fn (?\Carbon\CarbonInterface $date) => $date ? collect(str_split($date->format('Ymd')))->map(fn ($c) => '<span>'.$c.'</span>')->implode('') : '')
    @foreach($people as $person)
        <div class="sheet">
            <h1>FORMATO DC-3</h1>
            <h2>CONSTANCIA DE COMPETENCIAS O DE HABILIDADES LABORALES</h2>

            <div class="band">DATOS DEL TRABAJADOR</div>
            <table>
                <tr><td colspan="2"><span class="lbl">Nombre (anotar apellido paterno, apellido materno y nombre(s))</span><span class="val">{{ trim($person->last_name.' '.$person->middle_name.' '.$person->first_name) }}</span></td></tr>
                <tr>
                    <td style="width:50%;"><span class="lbl">Clave Única de Registro de Población</span><span class="val boxes">@foreach(str_split(str_pad((string) $person->curp, 18)) as $c)<span>{!! $c === ' ' ? '&nbsp;' : e($c) !!}</span>@endforeach</span></td>
                    <td><span class="lbl">Ocupación específica (catálogo nacional de ocupaciones)</span><span class="val"></span></td>
                </tr>
                <tr><td colspan="2"><span class="lbl">Puesto</span><span class="val">{{ $person->position }}</span></td></tr>
            </table>

            <div class="band">DATOS DE LA EMPRESA</div>
            <table>
                <tr><td colspan="2"><span class="lbl">Nombre o razón social (en caso de persona física, anotar apellido paterno, apellido materno y nombre(s))</span><span class="val">{{ $company['name'] }}</span></td></tr>
                <tr><td colspan="2"><span class="lbl">Registro Federal de Contribuyentes con homoclave (SHCP)</span><span class="val boxes">@foreach(str_split(str_pad((string) $company['rfc'], 13)) as $c)<span>{!! $c === ' ' ? '&nbsp;' : e($c) !!}</span>@endforeach</span></td></tr>
            </table>

            <div class="band">DATOS DEL PROGRAMA DE CAPACITACIÓN, ADIESTRAMIENTO Y PRODUCTIVIDAD</div>
            <table>
                <tr><td colspan="3"><span class="lbl">Nombre del curso</span><span class="val">{{ $training->name }}</span></td></tr>
                <tr>
                    <td style="width:25%;"><span class="lbl">Duración en horas</span><span class="val">{{ $training->hours !== null ? rtrim(rtrim($training->hours, '0'), '.') : '' }}</span></td>
                    <td colspan="2"><span class="lbl">Periodo de ejecución (año, mes, día)</span><span class="val boxes">De {!! $boxes($training->starts_on) !!} &nbsp; a {!! $boxes($training->ends_on ?? $training->starts_on) !!}</span></td>
                </tr>
                <tr><td colspan="3"><span class="lbl">Área temática del curso</span><span class="val">{{ $training->thematic_area ? $training->thematic_area.' · '.\App\Models\Training::THEMATIC_AREAS[$training->thematic_area] : '' }}</span></td></tr>
                <tr><td colspan="3"><span class="lbl">Nombre del agente capacitador o STPS</span><span class="val">{{ $training->instructor }}{{ $training->instructor_registry ? ' · Registro '.$training->instructor_registry : '' }}</span></td></tr>
            </table>

            <p class="legal">Los datos se asientan en esta constancia bajo protesta de decir verdad, apercibidos de la responsabilidad en que incurre todo aquel que no se conduce con verdad.</p>
            <div class="signs">
                <div><strong>{{ $training->instructor }}</strong>Instructor o tutor<br>Nombre y firma</div>
                <div><strong></strong>Patrón o representante legal<br>Nombre y firma</div>
                <div><strong></strong>Representante de los trabajadores<br>Nombre y firma</div>
            </div>
        </div>
    @endforeach
</body>
</html>
