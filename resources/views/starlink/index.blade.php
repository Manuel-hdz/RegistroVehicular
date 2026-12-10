@extends('layouts.app')

@section('content')
@php($alertNames = ['thermalThrottle' => 'Calor: baja velocidad', 'thermalShutdown' => 'Apagada por calor', 'motorsStuck' => 'Motores atorados',
    'mastNotNearVertical' => 'Mástil inclinado', 'slowEthernetSpeeds' => 'Cable de red lento', 'unexpectedLocation' => 'Ubicación no esperada',
    'isHeating' => 'Derritiendo nieve', 'roaming' => 'En roaming', 'dishWaterDetected' => 'Agua detectada', 'powerSupplyThermalThrottle' => 'Fuente caliente',
    'isPowerSaveIdle' => 'Ahorro de energía', 'installPending' => 'Actualización pendiente'])
@php($mbps = fn ($bps) => $bps === null ? '—' : number_format($bps / 1e6, 1).' Mbps')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Monitoreo Starlink</h2>
            <p>Estado de cada antena. El agente de cada sitio reporta cada 5 minutos; si no reporta en {{ \App\Models\StarlinkTerminal::STALE_MINUTES }} minutos, el enlace está caído o la PC del sitio está apagada.</p>
        </div>
    </div>

    @if($new = session('starlinkToken'))
        <div class="alert alert-warning" role="alert">
            <strong>Clave del agente de {{ $new['name'] }}:</strong> <code style="user-select:all;">{{ $new['token'] }}</code><br>
            Cópiala ahora al archivo de configuración del agente en el sitio. No se vuelve a mostrar.
        </div>
    @endif

    <div class="table-responsive" style="margin-bottom:16px;">
        <table class="table table-striped align-middle" style="width:100%;">
            <thead><tr><th>Antena</th><th>Estado</th><th>Último reporte</th><th style="text-align:right;">Latencia</th><th style="text-align:right;">Pérdida</th>
                <th style="text-align:right;">Obstrucción</th><th style="text-align:right;">Bajada / subida</th><th style="text-align:right;">Conectada 24 h</th><th>Alertas</th><th></th></tr></thead>
            <tbody>
                @forelse($terminals as $t)
                    @php($s = $stats->get($t->id))
                    @php($ok = $t->isReporting() && $t->state === \App\Models\StarlinkTerminal::CONNECTED)
                    <tr>
                        <td><strong>{{ $t->name }}</strong>@if($t->site)<div class="text-soft" style="font-size:12px;">{{ $t->site }}</div>@endif</td>
                        <td>
                            @if(! $t->last_report_at)<span class="pill pill-info">Sin instalar</span>
                            @elseif(! $t->isReporting())<span class="pill pill-danger">Sin reporte</span>
                            @else<span class="pill {{ $ok ? 'pill-ok' : 'pill-warn' }}">{{ $ok ? 'Conectada' : $t->state }}</span>@endif
                        </td>
                        <td style="white-space:nowrap;">{{ $t->last_report_at ? $t->last_report_at->format('d/m/Y H:i') : '—' }}@if($t->last_report_at)<div class="text-soft" style="font-size:12px;">{{ $t->last_report_at->locale('es')->diffForHumans() }}</div>@endif</td>
                        <td style="text-align:right;">{{ $t->latency_ms !== null ? number_format($t->latency_ms, 0).' ms' : '—' }}</td>
                        <td style="text-align:right;">{{ $t->drop_rate !== null ? number_format($t->drop_rate * 100, 1).'%' : '—' }}</td>
                        <td style="text-align:right;">{{ $t->obstruction !== null ? number_format($t->obstruction * 100, 1).'%' : '—' }}</td>
                        <td style="text-align:right; white-space:nowrap;">{{ $mbps($t->downlink_bps) }} / {{ $mbps($t->uplink_bps) }}</td>
                        <td style="text-align:right;">{{ $s ? number_format(min(100, $s->connected / $expected * 100), 0).'%' : '—' }}</td>
                        <td>@forelse($t->alerts ?? [] as $alert)<span class="pill pill-warn" style="margin:1px;">{{ $alertNames[$alert] ?? $alert }}</span>@empty — @endforelse</td>
                        <td class="table-actions">
                            <form method="POST" action="{{ route('starlink.regenerate', $t) }}" onsubmit="return confirm('¿Generar una clave nueva para {{ $t->name }}? La anterior deja de funcionar.')">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary" type="submit" title="Clave nueva para el agente">Nueva clave</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty-row">No hay antenas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <form method="POST" action="{{ route('starlink.store') }}" class="panel-soft">
        @csrf
        <h3 class="section-title"><i class="bi bi-plus-square"></i> Registrar antena</h3>
        <div class="form-grid">
            <div><label for="name">Nombre *</label><input id="name" name="name" value="{{ old('name') }}" maxlength="80" required placeholder="STARLINK OFICINA"></div>
            <div><label for="site">Sitio</label><input id="site" name="site" value="{{ old('site') }}" maxlength="120" placeholder="Mina San Martín"></div>
        </div>
        <div class="form-actions" style="border-top:0; padding-top:0; margin-top:12px;">
            <button class="btn btn-primary" type="submit"><i class="bi bi-check2"></i> Registrar y generar clave</button>
        </div>
    </form>
</div>
@endsection
