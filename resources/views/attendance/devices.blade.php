@extends('layouts.app')

@section('content')
@include('attendance.partials.styles')
<div class="card">
    <div class="at-head">
        <div>
            <h2>Checador</h2>
            <p>Dispositivos autorizados para registrar checadas en <strong>{{ route('attendance.kiosk') }}</strong>. Solo un dispositivo activado aquí puede checar.</p>
        </div>
        @include('attendance.partials.tabs')
    </div>

    @if(session('activation_link'))
        <div class="alert alert-warning" style="display:flex; gap:16px; align-items:center; flex-wrap:wrap;">
            <span class="qr-code" data-qr="{{ session('activation_link') }}" style="width:150px; height:150px; display:block;"></span>
            <div style="flex:1; min-width:240px;">
                <strong>Enlace de activación</strong> (solo se muestra ahora). Ábrelo en el dispositivo: escanea el QR o mándale el enlace.
                <input class="form-control form-control-sm mt-2" id="activationLink" value="{{ session('activation_link') }}" readonly onclick="this.select()">
                <button class="btn btn-sm btn-secondary mt-2" type="button" onclick="navigator.clipboard.writeText(document.getElementById('activationLink').value); this.textContent = 'Copiado';"><i class="bi bi-clipboard"></i> Copiar</button>
            </div>
        </div>
    @endif

    @if($canEdit)
        <form method="POST" action="{{ route('attendance.devices.store') }}" style="display:flex; gap:8px; flex-wrap:wrap; align-items:end;">
            @csrf
            <div>
                <label class="form-label" for="deviceName">Nuevo dispositivo</label>
                <input class="form-control" id="deviceName" name="name" maxlength="80" placeholder="Ej. Tableta unidad San Julián" required value="{{ old('name') }}">
            </div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Dar de alta</button>
        </form>
    @endif
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle at-table" style="width:100%;">
            <thead><tr><th>Dispositivo</th><th>Estado</th><th>Activado</th><th>Última conexión</th><th style="text-align:right;">Checadas hoy</th><th style="text-align:right;">Con foto</th>@if($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @forelse($devices as $device)
                    <tr>
                        <td><strong>{{ $device->name }}</strong></td>
                        <td><span class="at-badge {{ $device->device_hash ? 'at-asistencia' : 'at-descanso' }}">{{ $device->status_label }}</span></td>
                        <td>{{ $device->activated_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td>{{ $device->last_seen_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td style="text-align:right;">{{ $device->today_count }}</td>
                        <td style="text-align:right;">{{ $device->today_photo_count }}</td>
                        @if($canEdit)
                            <td style="text-align:right; white-space:nowrap;">
                                <form method="POST" action="{{ route('attendance.devices.link', $device) }}" style="display:inline;" onsubmit="return {{ $device->device_hash ? 'confirm(\'Al usar el enlace nuevo, el dispositivo que está activo deja de funcionar. ¿Continuar?\')' : 'true' }};">
                                    @csrf
                                    <button class="btn btn-sm btn-link" type="submit">Nuevo enlace</button>
                                </form>
                                @if($device->device_hash || $device->activation_expires_at?->isFuture())
                                    <form method="POST" action="{{ route('attendance.devices.revoke', $device) }}" style="display:inline;" onsubmit="return confirm('Este dispositivo ya no podrá registrar checadas. ¿Revocar?');">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-link text-danger" type="submit">Revocar</button>
                                    </form>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="at-muted">Aún no hay dispositivos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="at-note"><i class="bi bi-info-circle"></i> Si se pierde o roban un dispositivo, revócalo. Las checadas que llegan del reloj anterior siguen apareciendo en Asistencia.</p>
</div>

@if(session('activation_link'))
    <script src="@publicAsset('vendor/qrcode-generator/qrcode.js')"></script>
    <script>
        document.querySelectorAll('[data-qr]').forEach(function (el) {
            var qr = qrcode(0, 'M');
            qr.addData(el.dataset.qr);
            qr.make();
            el.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 2, scalable: true });
        });
    </script>
@endif
@endsection
