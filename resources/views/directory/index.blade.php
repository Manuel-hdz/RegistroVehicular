@extends('layouts.app')

@push('head')
<style>
    .dir-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(290px, 1fr)); gap:12px; }
    .dir-card { display:flex; flex-direction:column; gap:10px; padding:14px 16px; border:1px solid var(--line); border-radius:12px; background:#fff; min-width:0; }
    .dir-top { display:flex; gap:12px; align-items:center; min-width:0; }
    .dir-top .avatar { width:42px; height:42px; flex:0 0 42px; font-size:.9rem; }
    .dir-top strong { display:block; line-height:1.25; overflow-wrap:anywhere; }
    .dir-top small { display:block; line-height:1.3; }
    .dir-lines { display:grid; gap:3px; font-size:.86rem; }
    .dir-lines a, .dir-lines span { display:flex; align-items:center; gap:7px; color:var(--grey-700); min-width:0; overflow-wrap:anywhere; }
    .dir-lines a:hover { color:var(--green); }
    .dir-lines .bi { color:var(--grey-500); }
    .dir-mail { display:flex; align-items:center; gap:8px; min-width:0; }
    .dir-copy { flex:0 0 auto; margin-left:auto; display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; padding:0; border:0; border-radius:8px; background:transparent; color:var(--grey-700); font-size:.95rem; cursor:pointer; }
    .dir-copy:hover, .dir-copy.copied { background:#e8f4ee; color:var(--green); }
    .dir-copy .bi { color:inherit; }
    .dir-actions { display:flex; gap:6px; margin-top:auto; padding-top:4px; }
    .dir-actions .btn { flex:1 1 0; }
</style>
@endpush

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Directorio</h2>
            <p>Correos y teléfonos de las cuentas activas de Microsoft 365 (Outlook y Teams).</p>
        </div>
        @if($configured && auth()->user()->isSystemsUser())
            <div class="page-actions">
                <a class="btn btn-secondary" href="{{ route('directory.index', ['actualizar' => 1]) }}"><i class="bi bi-arrow-repeat"></i> Actualizar ahora</a>
            </div>
        @endif
    </div>

    @if(! $configured)
        <div class="panel-soft">
            <strong><i class="bi bi-plug"></i> Falta conectar con Microsoft 365.</strong>
            <p style="margin:6px 0 0;">
                @if(auth()->user()->isSystemsUser())
                    Registra una aplicación en Entra con el permiso <em>User.Read.All</em> (de aplicación, con consentimiento de administrador)
                    y captura <code>MS_GRAPH_TENANT_ID</code>, <code>MS_GRAPH_CLIENT_ID</code> y <code>MS_GRAPH_CLIENT_SECRET</code> en el archivo <code>.env</code> del servidor.
                @else
                    El área de Sistemas aún no conecta el directorio.
                @endif
            </p>
        </div>
    @elseif($error)
        <div class="error">{{ $error }}</div>
    @else
        <form method="GET" class="filter-bar">
            <div class="filter-wide">
                <label for="q">Buscar</label>
                <input type="search" id="q" name="q" value="{{ $search }}" placeholder="Nombre, correo, puesto o teléfono" autofocus>
            </div>
            <div>
                <label for="area">Departamento</label>
                <select id="area" name="area" onchange="this.form.submit()">
                    <option value="">Todos</option>
                    @foreach($departments as $d)
                        <option value="{{ $d }}" @selected($department === $d)>{{ $d }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search"></i> Buscar</button>
                @if($search !== '' || $department !== '')
                    <a class="btn btn-secondary" href="{{ route('directory.index') }}">Limpiar</a>
                @endif
            </div>
        </form>

        <p class="text-soft" style="margin:0 0 12px; font-size:.85rem;">
            {{ $users->count() }} de {{ $total }} contactos · actualizado {{ \Illuminate\Support\Carbon::parse($fetchedAt)->format('d/m/Y H:i') }}
        </p>

        @if($users->isEmpty())
            <div class="empty-row">Sin contactos que coincidan.</div>
        @else
            <div class="dir-grid">
                @foreach($users as $u)
                    @php($initials = collect(preg_split('/\s+/', $u['name']))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
                    @php($phone = $u['phones'][0] ?? $u['mobile'])
                    <div class="dir-card">
                        <div class="dir-top">
                            <span class="avatar">{{ $initials ?: '?' }}</span>
                            <div style="min-width:0;">
                                <strong>{{ $u['name'] }}</strong>
                                <small>{{ collect([$u['title'], $u['department']])->filter()->implode(' · ') ?: 'Sin puesto registrado' }}</small>
                            </div>
                        </div>
                        <div class="dir-lines">
                            <div class="dir-mail">
                                <a href="https://outlook.office.com/mail/deeplink/compose?to={{ urlencode($u['email']) }}" target="_blank" rel="noopener" title="Escribir en Outlook"><i class="bi bi-envelope"></i>{{ $u['email'] }}</a>
                                @if($u['email'])<button type="button" class="dir-copy" data-copy="{{ $u['email'] }}" title="Copiar correo" aria-label="Copiar el correo de {{ $u['name'] }}"><i class="bi bi-copy" aria-hidden="true"></i></button>@endif
                            </div>
                            @foreach($u['phones'] as $p)
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $p) }}"><i class="bi bi-telephone"></i>{{ $p }}</a>
                            @endforeach
                            @if($u['mobile'])
                                <a href="tel:{{ preg_replace('/[^\d+]/', '', $u['mobile']) }}"><i class="bi bi-phone"></i>{{ $u['mobile'] }}</a>
                            @endif
                            @if($u['office'])
                                <span><i class="bi bi-geo-alt"></i>{{ $u['office'] }}</span>
                            @endif
                        </div>
                        <div class="dir-actions">
                            <a class="btn btn-secondary btn-sm" href="https://outlook.office.com/mail/deeplink/compose?to={{ urlencode($u['email']) }}" target="_blank" rel="noopener" title="Escribir en Outlook"><i class="bi bi-envelope"></i> Correo</a>
                            <a class="btn btn-secondary btn-sm" href="https://teams.microsoft.com/l/chat/0/0?users={{ urlencode($u['email']) }}" target="_blank" rel="noopener" title="Chat en Teams"><i class="bi bi-microsoft-teams"></i> Chat</a>
                            <a class="btn btn-secondary btn-sm" href="https://teams.microsoft.com/l/call/0/0?users={{ urlencode($u['email']) }}" target="_blank" rel="noopener" title="Llamar por Teams"><i class="bi bi-camera-video"></i> Llamar</a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
@push('scripts')
<script>
    document.addEventListener('click', async function (event) {
        var button = event.target.closest('.dir-copy');
        if (!button) { return; }
        var icon = button.querySelector('.bi');
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            icon.className = 'bi bi-check-lg';
            button.classList.add('copied');
            button.title = 'Copiado';
        } catch (e) {
            // Sin permiso para el portapapeles: se muestra el correo para copiarlo a mano.
            window.prompt('Copia el correo:', button.dataset.copy);
            return;
        }
        clearTimeout(button.copyTimer);
        button.copyTimer = setTimeout(function () { icon.className = 'bi bi-copy'; button.classList.remove('copied'); button.title = 'Copiar correo'; }, 1500);
    });
</script>
@endpush
@endsection
