@php($a = $authorization)
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Autorización {{ $a->folio() }}</title>
    @include('equipment-custodies.partials.document-style')
    <style>
        .data th { width: 26%; }
        .data td { white-space: pre-line; overflow-wrap: anywhere; }
        .sign-panel input[type=text], .sign-panel textarea { width: 100%; box-sizing: border-box; padding: 9px; font: inherit; border: 1px solid #777; border-radius: 6px; }
        .sign-panel fieldset { border: 1px solid #ccc; border-radius: 6px; margin: 0 0 4mm; }
        .sign-panel fieldset label { display: block; padding: 6px 0; }
    </style>
</head>
<body>
    <div class="toolbar"><button type="button" class="btn light" onclick="window.print()">Imprimir</button></div>
    <div class="sheet">
        <div class="head">
            <img src="@publicAsset('images/logo_marca_oscuro.png')" alt="MARCA Shotcrete">
            <strong>{{ mb_strtoupper($a->field('Departamento') ?? '') }}</strong>
        </div>
        <h1>FORMATO DE AUTORIZACIÓN</h1>
        <div class="meta">
            <div>Folio: <b>{{ $a->folio() }}</b></div>
            <div>Fecha: <b>{{ $a->field('Fecha') }}</b></div>
        </div>
        @foreach(collect($a->fields)->where('section', '!==', '')->groupBy('section') as $section => $fields)
            <h2>{{ mb_strtoupper($section) }}</h2>
            <table class="data">
                @foreach($fields as $field)<tr><th scope="row">{{ $field['label'] }}</th><td>{{ $field['value'] ?: '—' }}</td></tr>@endforeach
            </table>
        @endforeach

        @if($a->justification_path)
            <h2>ANEXO</h2>
            <table class="data"><tr><th scope="row">Justificación</th><td>{{ $a->justificationName() }}{{ $signing ? ' (va adjunta en el correo que recibiste)' : '' }}</td></tr></table>
        @endif

        @unless($signing)
            <h2>RESOLUCIÓN</h2>
            <table class="data">
                <tr><th scope="row">Dictamen</th><td><b>{{ $a->decision ?? 'Pendiente de firma' }}</b></td></tr>
                <tr><th scope="row">Observaciones</th><td>{{ $a->observations ?: '—' }}</td></tr>
            </table>
            <div class="signs">
                <div>
                    <div class="box"></div>
                    <div class="line">SOLICITA<br>{{ $a->field('Nombre') }}<br>{{ $a->field('Puesto') }}</div>
                </div>
                <div>
                    <div class="box">@if($img = \App\Support\Signature::dataUri($a->signature_path))<img src="{{ $img }}" alt="Firma de quien resuelve">@endif</div>
                    <div class="line">RESUELVE<br>{{ $a->signer_name ?? $a->approver_email }}</div>
                </div>
            </div>
            @if($a->signed_at)
                <p style="font-size:8pt; color:#555; text-align:center; margin-top:4mm;">Firmado electrónicamente el {{ $a->signed_at->format('d/m/Y H:i') }} con el enlace enviado a {{ $a->approver_email }}, desde la dirección {{ $a->signed_ip }}.</p>
            @endif
        @endunless
    </div>

    @if($signing)
        <form class="sign-panel" method="POST" action="{{ route('projects.authorize.store', $a->sign_token) }}">
            @csrf
            @if($errors->any())<div class="alert err" role="alert">{{ $errors->first() }}</div>@endif
            <fieldset>
                <legend><b>Resolución</b></legend>
                @foreach(\App\Models\ProjectAuthorization::DECISIONS as $o)
                    <label><input type="radio" name="decision" value="{{ $o }}" @checked(old('decision') === $o) required> {{ $o }}</label>
                @endforeach
            </fieldset>
            <p><label for="observations">Observaciones (obligatorias si pides cambios o no autorizas)</label>
                <textarea id="observations" name="observations" rows="3" maxlength="2000">{{ old('observations') }}</textarea></p>
            <p><label for="signer_name">Tu nombre completo</label>
                <input type="text" id="signer_name" name="signer_name" maxlength="120" value="{{ old('signer_name') }}" autocomplete="name" required></p>
            <p>Dibuja tu firma con el dedo o el mouse dentro del recuadro.</p>
            <canvas class="pad" data-sign-pad role="img" aria-label="Recuadro para firmar"></canvas>
            <input type="hidden" name="signature" data-sign-value data-required>
            <p><button type="button" class="btn light" data-sign-clear>Borrar firma</button>
                <button type="submit" class="btn">Firmar y enviar</button></p>
        </form>
        @include('equipment-custodies.partials.sign-pad-script')
    @endif
</body>
</html>
