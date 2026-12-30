@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Notificaciones</h2>
            <p>Correos que reciben un aviso cuando se registra un hallazgo, sale material sin pase o se envía un traspaso a un almacén. Puedes poner varios, uno por renglón; vacío, no se envía.</p>
        </div>
    </div>
    <form id="notifications" method="POST" action="{{ route('notification-settings.update') }}">
        @csrf @method('PUT')
        @foreach($kinds as $kind => [$title, $when])
            @if($loop->index === count(\App\Support\FindingAlert::KINDS))
                <h3 style="margin:26px 0 4px;">Traspasos entre almacenes</h3>
                <p style="margin:0 0 14px; color:#6b7280;">Cada almacén tiene su propia lista: el aviso llega solo a los correos del almacén de destino.</p>
            @endif
            <div style="margin-bottom:18px;">
                <label for="emails_{{ $kind }}">{{ $title }}
                    <span class="pill {{ $emails[$kind] ? 'pill-ok' : 'pill-warn' }}">{{ $emails[$kind] ? 'Encendido · '.($n = substr_count($emails[$kind], "\n") + 1).($n === 1 ? ' correo' : ' correos') : 'Apagado' }}</span></label>
                <textarea id="emails_{{ $kind }}" name="emails[{{ $kind }}]" rows="{{ max(3, substr_count($emails[$kind], "\n") + 2) }}" inputmode="email" autocomplete="off" spellcheck="false" maxlength="1000" placeholder="uno@empresa.com&#10;otro@empresa.com">{{ old('emails.'.$kind, $emails[$kind]) }}</textarea>
                @if($directoryEmails)
                    <input type="text" data-directory-email data-add-email="emails_{{ $kind }}" autocomplete="off" aria-label="Agregar correo del directorio a {{ $title }}" placeholder="Agregar del directorio: escribe un nombre o correo" style="margin-top:6px;">
                @endif
                <small class="form-hint">{{ $when }}</small>
                @if($emails[$kind])<div style="margin-top:6px;"><button class="btn btn-secondary btn-sm" type="submit" form="test_{{ $kind }}"><i class="bi bi-send"></i> Enviar prueba a los correos guardados</button></div>@endif
            </div>
        @endforeach
        <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
    </form>
    @foreach($kinds as $kind => $info)
        <form id="test_{{ $kind }}" method="POST" action="{{ route('notification-settings.test', $kind) }}" hidden>@csrf</form>
    @endforeach
    @include('partials.directory-emails')
</div>
@endsection
