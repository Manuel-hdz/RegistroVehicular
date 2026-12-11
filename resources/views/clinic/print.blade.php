<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial clínico {{ $exam->folio }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 9pt; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 190mm; margin: 8mm auto; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #15803d; padding-bottom: 3mm; margin-bottom: 4mm; }
        .head strong { font-size: 12pt; display: block; }
        .head img { max-height: 16mm; }
        h1 { font-size: 12pt; text-align: center; margin: 0 0 4mm; letter-spacing: .06em; }
        h2 { font-size: 9.5pt; background: #f1f5f1; border: 1px solid #999; padding: 1mm 2mm; margin: 3mm 0 0; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); border-left: 1px solid #999; border-top: 0; }
        .grid div { border-right: 1px solid #999; border-bottom: 1px solid #999; padding: 1mm 2mm; min-height: 7mm; }
        .grid .wide { grid-column: 1 / -1; white-space: pre-line; }
        .grid span { display: block; font-size: 7pt; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #999; padding: 1mm 2mm; text-align: left; }
        .conf { text-align: center; font-size: 7.5pt; color: #555; margin-top: 3mm; }
        .signs { width: 80mm; margin: 16mm auto 0; text-align: center; border-top: 1px solid #111; padding-top: 1mm; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto 14mm; } h2 { break-after: avoid; } .conf { position: fixed; bottom: 0; left: 0; right: 0; } }
    </style>
</head>
<body>
    @php($form = \App\Support\MedicalExamForm::class)
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div>
                @if($company['logo'])<img src="@publicAsset($company['logo'])" alt="">@endif
                <strong>{{ $company['name'] }}</strong>{{ $company['address'] }}
            </div>
            <div style="text-align:right;"><b>{{ $exam->folio }}</b><br>{{ $exam->examined_on->format('d/m/Y') }}</div>
        </div>
        <h1>HISTORIAL CLÍNICO · {{ mb_strtoupper($form::EXAM_TYPES[$exam->exam_type] ?? $exam->exam_type) }}</h1>
        <div class="grid">
            <div style="grid-column: span 2;"><span>Nombre</span>{{ $exam->full_name }}</div>
            <div><span>Número de empleado</span>{{ $exam->employee_number }}</div>
            <div><span>Empresa</span>{{ $exam->company }}</div>
            <div style="grid-column: span 2;"><span>Puesto a realizar</span>{{ $exam->position }}</div>
            <div style="grid-column: span 2;"><span>Médico</span>{{ $exam->doctor }}</div>
        </div>
        @foreach($form::SECTIONS as $section => $definition)
            @if(! empty($exam->data[$section]))
            <h2>{{ $definition['label'] }}</h2>
            <div class="grid">
                @foreach($definition['fields'] as $key => [$label, $fieldType])
                    @continue($exam->value($section, $key) === null)
                    <div class="{{ $fieldType === 'long' ? 'wide' : '' }}"><span>{{ $label }}</span>{{ $exam->value($section, $key) }}</div>
                @endforeach
            </div>
            @endif
            @if($section === 'no_patologicos' && ! empty($exam->data['trabajo']))
                <h2>Historial laboral</h2>
                <table>
                    <thead><tr>@foreach($form::WORK_HISTORY as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>@foreach($exam->data['trabajo'] as $row)<tr>@foreach(array_keys($form::WORK_HISTORY) as $key)<td>{{ $row[$key] ?? '' }}</td>@endforeach</tr>@endforeach</tbody>
                </table>
            @endif
        @endforeach
        <div class="signs">
            {{ $exam->doctor }}<br>{{ $doctor?->designated ? 'Médico ocupacional designado' : 'Médico' }}@if($doctor?->license)<br>Céd. Prof. {{ $doctor->license }}@endif
        </div>
        <p class="conf">Documento confidencial. Expediente clínico conforme a la NOM-004-SSA3-2012, Del expediente clínico. Contiene datos personales sensibles protegidos
            por la Ley Federal de Protección de Datos Personales en Posesión de los Particulares: prohibida su divulgación sin consentimiento del titular.</p>
    </div>
</body>
</html>
