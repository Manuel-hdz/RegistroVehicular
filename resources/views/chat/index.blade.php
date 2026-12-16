@extends('layouts.app')

@section('content')
<style>
    .chat-layout { display: grid; grid-template-columns: 300px 1fr; gap: 12px; align-items: start; }
    @media (max-width: 860px) { .chat-layout { grid-template-columns: 1fr; } .chat-layout.has-current .chat-side { display: none; } }
    .chat-list { list-style: none; margin: 0; padding: 0; max-height: 52vh; overflow-y: auto; }
    .chat-list a { display: flex; justify-content: space-between; gap: 8px; padding: 9px 10px; border-radius: 8px; color: inherit; text-decoration: none; }
    .chat-list a:hover, .chat-list a.active { background: #eef4f0; }
    .chat-list small { color: #6b7280; display: block; }
    .chat-badge { background: #b91c1c; color: #fff; border-radius: 999px; font-size: .75rem; padding: 1px 7px; align-self: center; }
    .chat-messages { height: 58vh; overflow-y: auto; padding: 10px; background: #f8faf9; border-radius: 10px; border: 1px solid #e5e7eb; }
    .chat-msg { display: flex; margin: 6px 0; }
    .chat-msg.mine { justify-content: flex-end; }
    .chat-bubble { max-width: 75%; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 7px 10px; }
    .chat-msg.mine .chat-bubble { background: #dcf3e5; border-color: #bfe3cc; }
    .chat-author { font-weight: 700; font-size: .8rem; color: #173629; }
    .chat-body { white-space: pre-wrap; overflow-wrap: anywhere; }
    .chat-time { font-size: .72rem; color: #6b7280; text-align: right; margin-top: 2px; }
    .chat-image { max-width: 240px; max-height: 240px; border-radius: 8px; display: block; margin-top: 4px; }
    .chat-file { display: inline-flex; gap: 6px; align-items: center; margin-top: 4px; }
    .chat-compose { display: flex; gap: 8px; align-items: flex-end; margin-top: 10px; }
    .chat-compose textarea { flex: 1 1 auto; width: auto; min-width: 0; resize: vertical; min-height: 44px; }
    .chat-compose .btn { flex: 0 0 auto; width: auto; }
</style>

<div class="chat-layout {{ $current ? 'has-current' : '' }}">
    <div class="card chat-side">
        <h2 style="margin:0 0 8px;">Chat</h2>
        <ul class="chat-list">
            @forelse($conversations as $conversation)
                <li>
                    <a href="{{ route('chat.show', $conversation) }}" class="{{ $current?->id === $conversation->id ? 'active' : '' }}">
                        <span>
                            <strong>@if($conversation->is_group)<i class="bi bi-people"></i> @endif{{ $conversation->titleFor(auth()->user()) }}</strong>
                            <small>{{ $conversation->last_message_at?->format('d/m H:i') ?? 'Sin mensajes' }}</small>
                        </span>
                        @if(($unread[$conversation->id] ?? 0) > 0)<span class="chat-badge">{{ $unread[$conversation->id] }}</span>@endif
                    </a>
                </li>
            @empty
                <li style="color:#6b7280; padding:8px;">Aún no tienes conversaciones.</li>
            @endforelse
        </ul>

        <details style="margin-top:12px;" @if($errors->has('user_id')) open @endif>
            <summary style="cursor:pointer; font-weight:600;">Nueva conversación</summary>
            <form method="POST" action="{{ route('chat.direct') }}" style="margin-top:8px;">
                @csrf
                <select name="user_id" required>
                    <option value="">Elige a una persona…</option>
                    @foreach($people as $person)<option value="{{ $person->id }}">{{ $person->name }}{{ $person->department ? ' · '.$person->department : '' }}</option>@endforeach
                </select>
                <button class="btn btn-primary btn-sm" type="submit" style="margin-top:6px;">Abrir</button>
            </form>
        </details>
        <details style="margin-top:8px;" @if($errors->has('name') || $errors->has('members')) open @endif>
            <summary style="cursor:pointer; font-weight:600;">Nuevo grupo</summary>
            <form method="POST" action="{{ route('chat.groups.store') }}" style="margin-top:8px;">
                @csrf
                <input name="name" maxlength="80" placeholder="Nombre del grupo" value="{{ old('name') }}" required>
                <select name="members[]" multiple size="8" required style="margin-top:6px;" aria-label="Integrantes">
                    @foreach($people as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach
                </select>
                <small style="color:#6b7280;">Ctrl + clic para elegir varias personas.</small>
                <button class="btn btn-primary btn-sm" type="submit" style="margin-top:6px;">Crear grupo</button>
            </form>
        </details>
    </div>

    <div class="card">
        @if($current)
            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px; flex-wrap:wrap;">
                <div>
                    <a href="{{ route('chat.index') }}" class="d-md-none" style="font-size:.85rem;">← Conversaciones</a>
                    <h3 style="margin:0;">{{ $current->titleFor(auth()->user()) }}</h3>
                    @if($current->is_group)<small style="color:#6b7280;">{{ $current->participants->pluck('name')->implode(', ') }}</small>@endif
                </div>
                @if($current->is_group)
                    <details>
                        <summary style="cursor:pointer;">Integrantes</summary>
                        <form method="POST" action="{{ route('chat.members', $current) }}" style="margin-top:6px;">
                            @csrf
                            <select name="members[]" multiple size="6" aria-label="Agregar personas">
                                @foreach($people->whereNotIn('id', $current->participants->pluck('id')) as $person)<option value="{{ $person->id }}">{{ $person->name }}</option>@endforeach
                            </select>
                            <button class="btn btn-secondary btn-sm" type="submit" style="margin-top:6px;">Agregar</button>
                        </form>
                        <form method="POST" action="{{ route('chat.leave', $current) }}" onsubmit="return confirm('¿Salir del grupo?');" style="margin-top:6px;">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm" type="submit">Salir del grupo</button>
                        </form>
                    </details>
                @endif
            </div>

            <div class="chat-messages" id="chatMessages" style="margin-top:10px;">
                @if($hasOlder)
                    <div style="text-align:center;"><a href="{{ route('chat.show', [$current, 'antes' => $messages->first()->id]) }}">Ver mensajes anteriores</a></div>
                @endif
                @forelse($messages as $message)
                    @include('chat.message', ['message' => $message, 'me' => auth()->user()])
                @empty
                    <p id="chatEmpty" style="color:#6b7280; text-align:center;">Escribe el primer mensaje.</p>
                @endforelse
            </div>

            <form method="POST" action="{{ route('chat.send', $current) }}" enctype="multipart/form-data" class="chat-compose" id="chatForm">
                @csrf
                <textarea name="body" maxlength="4000" placeholder="Escribe un mensaje (Enter envía, Mayús + Enter salto de línea)" aria-label="Mensaje">{{ old('body') }}</textarea>
                <label class="btn btn-outline-secondary" title="Adjuntar foto o PDF" style="margin:0;">
                    <i class="bi bi-paperclip"></i><input type="file" name="attachment" accept="image/*,application/pdf" hidden id="chatFile">
                </label>
                <button class="btn btn-primary" type="submit"><i class="bi bi-send"></i></button>
            </form>
            <small id="chatFileName" style="color:#6b7280;"></small>
        @else
            <p style="color:#6b7280; margin:0;">Elige una conversación o inicia una nueva.</p>
        @endif
    </div>
</div>

@if($current)
<script>
(() => {
    const box = document.getElementById('chatMessages');
    const form = document.getElementById('chatForm');
    const file = document.getElementById('chatFile');
    const pollUrl = @json(route('chat.poll', $current));
    let lastId = {{ (int) ($messages->last()?->id ?? 0) }};
    let busy = false;
    const atBottom = () => box.scrollHeight - box.scrollTop - box.clientHeight < 80;
    box.scrollTop = box.scrollHeight;

    const poll = async () => {
        if (busy || document.hidden) return;
        busy = true;
        try {
            const response = await fetch(pollUrl + '?despues=' + lastId, { headers: { 'Accept': 'application/json' } });
            if (response.ok) {
                const data = await response.json();
                if (data.last_id) {
                    const stick = atBottom();
                    document.getElementById('chatEmpty')?.remove();
                    box.insertAdjacentHTML('beforeend', data.html);
                    lastId = data.last_id;
                    if (stick) box.scrollTop = box.scrollHeight;
                }
            }
        } finally { busy = false; }
    };
    setInterval(poll, 4000);
    document.addEventListener('visibilitychange', poll);

    file.addEventListener('change', () => document.getElementById('chatFileName').textContent = file.files[0] ? 'Adjunto: ' + file.files[0].name : '');
    form.body.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); form.requestSubmit(); }
    });
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.body.value.trim() && !file.files.length) return;
        const button = form.querySelector('button[type=submit]');
        const icon = '<i class="bi bi-send"></i>';
        button.disabled = true;
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { 'Accept': 'application/json' } });
            if (response.ok) {
                form.reset();
                document.getElementById('chatFileName').textContent = '';
                await poll();
                box.scrollTop = box.scrollHeight;
            } else {
                const data = await response.json().catch(() => ({}));
                alert(Object.values(data.errors || {}).flat()[0] || 'No se pudo enviar el mensaje.');
            }
        } finally {
            // El layout pone "Cargando" en todo envío; aquí el envío es por fetch, así que se restaura siempre.
            button.innerHTML = icon; button.disabled = false; button.removeAttribute('aria-busy'); delete button.dataset.loading;
            form.body.focus();
        }
    });
})();
</script>
@endif
@endsection
