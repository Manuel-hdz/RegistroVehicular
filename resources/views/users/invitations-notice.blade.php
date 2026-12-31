{{-- Aviso a los superadministradores: aparece en todas las pantallas mientras haya solicitudes de registro por revisar. --}}
@if(auth()->user()->role === 'superadmin' && ! request()->routeIs('user-invitations.*') && ($pendingUsers = \App\Models\UserInvitation::pendingCount()))
    <div class="alert alert-warning" role="status" style="display:flex; justify-content:space-between; align-items:center; gap:8px 16px; flex-wrap:wrap;">
        <span><i class="bi bi-person-plus"></i> <strong>{{ $pendingUsers === 1 ? 'Hay 1 solicitud de registro' : 'Hay '.$pendingUsers.' solicitudes de registro' }}</strong> por aceptar o denegar.</span>
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('user-invitations.index') }}">Revisar</a>
    </div>
@endif
