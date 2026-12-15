<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Expediente · {{ $personnel->full_name }}</title>
    <style>
        @page { size: letter; margin: 12mm; }
        body { font-family: Calibri, Arial, Helvetica, sans-serif; color: #111; margin: 0; font-size: 9.5pt; }
        .toolbar { padding: 10px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .sheet { width: 190mm; margin: 10mm auto; border: 1px solid #111; padding: 6mm 9mm; box-sizing: border-box; }
        .head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 5mm; }
        .head img { max-height: 16mm; max-width: 60mm; }
        .head .company { font-weight: bold; font-size: 11pt; }
        .meta { width: 85mm; text-align: center; font-weight: bold; }
        .meta div { border-bottom: 1px solid #111; padding: 1.3mm 0; }
        .row { display: flex; gap: 6mm; border-bottom: 1px solid #111; padding: 1.6mm 0; font-weight: bold; text-transform: uppercase; }
        .row > span { flex: 1; }
        .row > span.auto { flex: 0 0 auto; }
        .row .lower { text-transform: none; }
        .body { display: flex; gap: 8mm; margin-top: 4mm; }
        .checks { flex: 1; }
        .check { display: flex; align-items: center; gap: 3mm; margin: 2.2mm 0; font-size: 10pt; }
        .check .label { flex: 1; border-bottom: 1px dotted #555; }
        .check .box { width: 9mm; height: 5mm; border: 1px solid #111; text-align: center; font-weight: bold; line-height: 5mm; font-size: 9pt; }
        .side { width: 52mm; }
        .side .date { display: flex; justify-content: space-between; align-items: center; margin-bottom: 3mm; font-weight: bold; }
        .side .date span:last-child { border: 1px solid #111; padding: 1mm 2mm; min-width: 20mm; text-align: center; }
        .photo { border: 1px solid #111; height: 50mm; display: flex; align-items: center; justify-content: center; margin-top: 4mm; overflow: hidden; }
        .photo img { max-width: 100%; max-height: 100%; }
        .caption { text-align: center; font-weight: bold; margin-top: 1.5mm; }
        h2 { font-size: 10pt; margin: 6mm 0 2mm; border-bottom: 2px solid #15803d; padding-bottom: 1mm; }
        table { width: 100%; border-collapse: collapse; }
        td, th { border: 1px solid #999; padding: 1.2mm 2mm; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; width: 38mm; font-weight: bold; }
        .foot { margin-top: 5mm; font-size: 8pt; color: #555; text-align: right; }
        @media print { .toolbar { display: none; } .sheet { margin: 0 auto; } h2, table { break-inside: avoid; } }
    </style>
</head>
<body>
@php
    $p = $personnel;
    $d = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('d/m/Y') : '';
    $docs = $p->documents->toBase()->groupBy('type');
    $notApplicable = $p->documents_not_applicable ?? [];
    $driver = $p->drivers->firstWhere('active', true);
    $otherDocs = $docs->get('otros', collect())->pluck('original_name')->implode(', ');
@endphp
    <div class="toolbar"><button type="button" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <div><img src="@publicAsset('images/logo_marca.png')" alt="{{ $company['name'] }}"></div>
            <div class="meta">
                <div>FECHA: {{ $d($p->hire_date) }}</div>
                <div>PROYECTO: {{ mb_strtoupper($p->cost_control_name ?: $p->department) }}</div>
                <div style="font-size:8.5pt;">PUESTO: {{ mb_strtoupper($p->position) }}</div>
            </div>
        </div>

        <div class="row"><span>Nombre: {{ $p->full_name }}</span><span class="auto">Edad: {{ $p->birth_date ? $p->birth_date->age.' años' : '' }}</span></div>
        <div class="row"><span>Estado civil: {{ $p->marital_status }}</span><span class="auto"># Dependientes: {{ $p->dependents }}</span></div>
        <div class="row"><span>Domicilio: {{ $p->address }}</span></div>
        <div class="row"><span>Lugar de nacimiento: {{ $p->birthplace }}</span></div>
        <div class="row">
            <span>Teléfono: {{ $p->phone }}</span>
            <span>Tipo de sangre: {{ $p->blood_type }}</span>
            <span class="auto">Tallas Ov: {{ $p->overall_size }}<br>Casquillo: {{ $p->safety_boot_size }}<br>Hule: {{ $p->rubber_boot_size }}</span>
        </div>
        <div class="row"><span>Correo: <span class="lower">{{ $p->email }}</span></span></div>
        <div class="row"><span>Escolaridad: {{ $p->education_level }}{{ $p->career ? ' · '.$p->career : '' }}</span></div>
        <div class="row"><span>Persona de contacto en caso de emergencia: {{ $p->emergency_contact_name }}</span></div>
        <div class="row"><span>Teléfono: {{ $p->emergency_contact_phone }}</span></div>

        <div class="body">
            <div class="checks">
                @foreach(\App\Models\PersonnelDocument::TYPES as $type => $label)
                    @continue($type === 'otros')
                    <div class="check">
                        <span style="width:7mm;">{{ $loop->iteration }}.-</span>
                        <span class="label">{{ $label }}</span>
                        <span class="box">{{ $docs->has($type) ? 'X' : (in_array($type, $notApplicable, true) ? 'N/A' : '') }}</span>
                    </div>
                @endforeach
                <div class="check"><span style="width:7mm;">16.-</span><span class="label">Otros: {{ $otherDocs }}</span></div>
            </div>
            <div class="side">
                <div class="date"><span>Inducción</span><span>{{ $d($p->induction_date) }}</span></div>
                <div class="date"><span>Ex. médico</span><span>{{ $d($lastMedicalExamOn) }}</span></div>
                <div class="photo">@if($p->photoFile())<img src="{{ route('personnel.photo', $p) }}" alt="">@endif</div>
                <div class="caption">Fotografía</div>
            </div>
        </div>

        <h2>Datos del trabajador</h2>
        <table>
            <tr><th>No. de empleado</th><td>{{ $p->employee_number }}</td><th>Estatus</th><td>{{ $p->active ? 'Activo' : 'Baja '.$d($p->terminated_at) }}</td></tr>
            <tr><th>CURP</th><td>{{ $p->curp }}</td><th>RFC</th><td>{{ $p->rfc }}</td></tr>
            <tr><th>NSS</th><td>{{ $p->nss }}</td><th>Fecha de nacimiento</th><td>{{ $d($p->birth_date) }}</td></tr>
            <tr><th>Sexo</th><td>{{ $p->sex }}</td><th>Nacionalidad</th><td>{{ $p->nationality }}</td></tr>
            <tr><th>Departamento</th><td>{{ $p->department }}</td><th>Centro de costos</th><td>{{ $p->cost_control_name }}</td></tr>
            <tr><th>Contrato</th><td>{{ $p->contract_type }}</td><th>Vencimiento</th><td>{{ $d($p->contract_ends_on) }}</td></tr>
            <tr><th>Jornada</th><td>{{ $p->workday_hours ? $p->workday_hours.' horas' : '' }}</td><th>Antigüedad</th><td>{{ $p->seniority_label }}</td></tr>
            <tr><th>Cuenta bancaria</th><td>{{ $p->account_number }} {{ $p->account_type ? '('.$p->account_type.')' : '' }}</td><th>Discapacidad</th><td>{{ $p->disability }}</td></tr>
            <tr><th>Licencia de conducir</th><td>{{ $driver?->license }}</td><th>Vigencia</th><td>{{ $d($driver?->license_expires_at) }}</td></tr>
        </table>

        @if($p->beneficiaries->isNotEmpty())
            <h2>Beneficiarios</h2>
            <table>
                <tr><th style="width:auto;">Nombre</th><th style="width:auto;">Parentesco</th><th style="width:auto;">Edad</th><th style="width:auto;">%</th></tr>
                @foreach($p->beneficiaries as $beneficiary)
                    <tr><td>{{ $beneficiary->name }}</td><td>{{ $beneficiary->relationship }}</td><td>{{ $beneficiary->age }}</td><td>{{ $beneficiary->percentage !== null ? rtrim(rtrim(number_format((float) $beneficiary->percentage, 2), '0'), '.') : '' }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($eppLines->isNotEmpty() || $custodies->isNotEmpty())
            <h2>EPP y equipo asignado</h2>
            <table>
                <tr><th style="width:auto;">Fecha</th><th style="width:auto;">Concepto</th><th style="width:auto;">Cantidad / serie</th><th style="width:auto;">Origen</th></tr>
                @foreach($eppLines as $exit)
                    <tr><td>{{ $d($exit->exit_date) }}</td><td>{{ $exit->part?->name }}</td><td>{{ rtrim(rtrim(number_format($exit->quantity - $exit->returns_sum_quantity, 2), '0'), '.') }} {{ $exit->part?->unit }}</td><td>Almacén {{ $exit->exit_folio ?? $exit->voucher_number }}</td></tr>
                @endforeach
                @foreach($custodies as $custody)
                    <tr><td>{{ $d($custody->assigned_at) }}</td><td>{{ \App\Models\EquipmentCustody::TYPE_SINGULAR[$custody->equipment_type] ?? $custody->equipment_type }} {{ $custody->brand }} {{ $custody->model }}</td><td>{{ $custody->serial_number }}</td><td>Sistemas, resguardo {{ $custody->folio() }}</td></tr>
                @endforeach
            </table>
        @endif

        @if($p->notes)
            <h2>Observaciones</h2>
            <p style="margin:0; white-space:pre-line;">{{ $p->notes }}</p>
        @endif

        <div class="foot">Impreso el {{ now()->format('d/m/Y H:i') }}</div>
    </div>
</body>
</html>
