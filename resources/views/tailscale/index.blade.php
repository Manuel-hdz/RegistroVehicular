@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Red Tailscale</h2>
            <p>Equipos y unidades de la red privada, con las subredes (VLAN) que anuncia cada uno. Primero salen los que están fuera de línea.@if($fetchedAt) Consultado {{ \Illuminate\Support\Carbon::parse($fetchedAt)->format('H:i:s') }}.@endif</p>
        </div>
        @if($configured)<div class="page-actions"><a class="btn btn-secondary" href="{{ route('tailscale.index', ['actualizar' => 1] + request()->only('estado', 'buscar')) }}"><i class="bi bi-arrow-clockwise"></i> Actualizar</a></div>@endif
    </div>

    @if(! $configured)
        <div class="alert alert-info">Falta conectar Tailscale: pon en el <code>.env</code> del servidor un cliente OAuth de solo lectura (<code>TAILSCALE_OAUTH_CLIENT_ID</code> y <code>TAILSCALE_OAUTH_CLIENT_SECRET</code>) o una clave de API (<code>TAILSCALE_API_KEY</code>).</div>
    @elseif($error)
        <div class="alert alert-danger">{{ $error }}</div>
    @else
        <div class="stat-grid" style="margin-bottom:16px;">
            <div class="stat-tile"><small>Equipos</small><strong>{{ $totals['all'] }}</strong></div>
            <div class="stat-tile"><small>En línea</small><strong>{{ $totals['online'] }}</strong></div>
            <div class="stat-tile"><small>Fuera de línea</small><strong>{{ $totals['all'] - $totals['online'] }}</strong></div>
            <div class="stat-tile"><small>Llave vence en 30 días</small><strong>{{ $totals['expiring'] }}</strong></div>
            <div class="stat-tile"><small>Con actualización</small><strong>{{ $totals['updates'] }}</strong></div>
        </div>

        <form method="GET" class="filter-bar">
            <div>
                <label for="estado">Estado</label>
                <select id="estado" name="estado">
                    <option value="">Todos</option>
                    <option value="en-linea" @selected($status === 'en-linea')>En línea</option>
                    <option value="fuera" @selected($status === 'fuera')>Fuera de línea</option>
                </select>
            </div>
            <div class="filter-wide"><label for="buscar">Buscar</label><input id="buscar" name="buscar" value="{{ $search }}" placeholder="Nombre, IP, etiqueta o subred"></div>
            <div class="filter-actions"><button class="btn btn-secondary" type="submit"><i class="bi bi-funnel"></i> Filtrar</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-striped align-middle" style="width:100%;">
                <thead><tr><th>Equipo</th><th>Estado</th><th>IP Tailscale</th><th>Subredes</th><th>Sistema</th><th>Llave vence</th></tr></thead>
                <tbody>
                    @forelse($devices as $d)
                        <tr>
                            <td><strong>{{ $d['name'] }}</strong>@if($d['tags'])<div>@foreach($d['tags'] as $tag)<span class="pill pill-info" style="margin:1px;">{{ $tag }}</span>@endforeach</div>@endif
                                @if(! $d['authorized'])<div><span class="pill pill-warn">Sin autorizar</span></div>@endif</td>
                            <td style="white-space:nowrap;">
                                <span class="pill {{ $d['online'] ? 'pill-ok' : 'pill-danger' }}">{{ $d['online'] ? 'En línea' : 'Fuera de línea' }}</span>
                                @if(! $d['online'] && $d['last_seen'])<div class="text-soft" style="font-size:12px;">Visto {{ $d['last_seen']->locale('es')->diffForHumans() }}</div>@endif
                            </td>
                            <td><code>{{ $d['ip'] ?? '—' }}</code></td>
                            <td>
                                @forelse($d['routes'] as $route)
                                    <span class="pill {{ $route['enabled'] ? 'pill-ok' : 'pill-warn' }}" style="margin:1px;" title="{{ $route['enabled'] ? 'Aprobada' : 'Anunciada, sin aprobar en la consola' }}">{{ $route['cidr'] }}</span>
                                @empty — @endforelse
                                @if($d['exit_node'])<span class="pill pill-info" style="margin:1px;">Nodo de salida</span>@endif
                            </td>
                            <td>{{ $d['os'] ?: '—' }}@if($d['update'])<div><span class="pill pill-warn">Actualización disponible</span></div>@endif</td>
                            <td style="white-space:nowrap;">
                                @if($d['expires'])<span class="pill {{ $d['expires']->isPast() ? 'pill-danger' : ($d['expires']->lt(now()->addDays(30)) ? 'pill-warn' : 'pill-ok') }}">{{ $d['expires']->format('d/m/Y') }}</span>
                                @else<span class="text-soft">No vence</span>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty-row">No hay equipos con ese filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
