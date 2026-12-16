{{-- Chat: estilos de los mensajes (también los usa la página de Chat) y ventana flotante en la esquina. --}}
<style>
    .chat-msg { display: flex; margin: 6px 0; }
    .chat-msg.mine { justify-content: flex-end; }
    .chat-bubble { max-width: 75%; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 7px 10px; }
    .chat-msg.mine .chat-bubble { background: #dcf3e5; border-color: #bfe3cc; }
    .chat-author { font-weight: 700; font-size: .8rem; color: #173629; }
    .chat-body { white-space: pre-wrap; overflow-wrap: anywhere; }
    .chat-time { font-size: .72rem; color: #6b7280; text-align: right; margin-top: 2px; }
    .chat-image { max-width: 240px; max-height: 240px; border-radius: 8px; display: block; margin-top: 4px; }
    .chat-file { display: inline-flex; gap: 6px; align-items: center; margin-top: 4px; }

    .chatf-launcher { position: fixed; right: 20px; bottom: 20px; z-index: 1900; width: 56px; height: 56px; border-radius: 50%; border: 0;
        background: var(--green, #1f6b46); color: #fff; font-size: 1.5rem; box-shadow: 0 6px 18px rgba(0,0,0,.25); cursor: pointer; }
    .chatf-launcher .chatf-count { position: absolute; top: -2px; right: -2px; background: #b91c1c; color: #fff; border-radius: 999px;
        font-size: .72rem; font-weight: 700; padding: 1px 6px; line-height: 1.4; }
    .chatf-panel { position: fixed; right: 20px; bottom: 86px; z-index: 1900; width: 340px; height: min(480px, calc(100vh - 110px));
        background: #fff; border: 1px solid #d9e3dd; border-radius: 14px; box-shadow: 0 12px 32px rgba(0,0,0,.22);
        display: flex; flex-direction: column; overflow: hidden; }
    .chatf-panel[hidden] { display: none; }
    .chatf-head { display: flex; align-items: center; gap: 8px; padding: 10px 12px; background: var(--green, #1f6b46); color: #fff; }
    .chatf-head strong { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .chatf-head button, .chatf-head a { background: none; border: 0; color: #fff; font-size: 1.05rem; padding: 0 4px; cursor: pointer; text-decoration: none; }
    .chatf-body { flex: 1; overflow-y: auto; padding: 8px 10px; background: #f8faf9; }
    .chatf-item { display: flex; width: 100%; justify-content: space-between; gap: 8px; padding: 9px 8px; border: 0; background: none;
        border-radius: 8px; text-align: left; cursor: pointer; color: inherit; }
    .chatf-item:hover { background: #eef4f0; }
    .chatf-item small { display: block; color: #6b7280; }
    .chatf-badge { background: #b91c1c; color: #fff; border-radius: 999px; font-size: .72rem; padding: 1px 7px; align-self: center; }
    .chatf-new { padding: 8px 10px; border-top: 1px solid #e5e7eb; }
    .chatf-compose { display: flex; gap: 6px; align-items: flex-end; padding: 8px; border-top: 1px solid #e5e7eb; }
    .chatf-compose textarea { flex: 1 1 auto; width: auto; min-width: 0; min-height: 38px; max-height: 110px; resize: none; padding: .4rem .6rem; }
    .chatf-compose .btn { flex: 0 0 auto; width: auto; padding: .35rem .6rem; }
    .chatf-panel .chat-bubble { max-width: 85%; }
    .chatf-panel .chat-image { max-width: 200px; }
    @media (max-width: 600px) {
        .chatf-panel { right: 0; left: 0; bottom: 0; width: 100%; height: 100%; border-radius: 0; z-index: 2100; }
        .chatf-launcher { right: 14px; bottom: 14px; }
    }
    @media print { .chatf-launcher, .chatf-panel { display: none !important; } }
</style>

@unless(request()->routeIs('chat.*'))
<button type="button" class="chatf-launcher" id="chatfLauncher" aria-label="Abrir chat" title="Chat" aria-expanded="false" aria-controls="chatfPanel">
    <i class="bi bi-chat-dots-fill"></i>
    <span class="chatf-count" id="chatfCount" hidden></span>
</button>
<section class="chatf-panel" id="chatfPanel" hidden aria-label="Chat">
    <div class="chatf-head">
        <button type="button" id="chatfBack" hidden aria-label="Volver a las conversaciones"><i class="bi bi-arrow-left"></i></button>
        <strong id="chatfTitle">Chat</strong>
        <a id="chatfFull" href="{{ route('chat.index') }}" title="Abrir en pantalla completa" aria-label="Abrir en pantalla completa"><i class="bi bi-box-arrow-up-right"></i></a>
        <button type="button" id="chatfClose" aria-label="Cerrar chat"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="chatf-body" id="chatfBody"></div>
    <div class="chatf-new" id="chatfNew">
        <select id="chatfPeople" aria-label="Nueva conversación"><option value="">+ Nueva conversación…</option></select>
    </div>
    <div class="chatf-compose" id="chatfCompose" hidden>
        <textarea id="chatfText" maxlength="4000" rows="1" placeholder="Escribe un mensaje…" aria-label="Mensaje"></textarea>
        <label class="btn btn-outline-secondary" title="Adjuntar foto o PDF" style="margin:0;">
            <i class="bi bi-paperclip"></i><input type="file" id="chatfFile" accept="image/*,application/pdf" hidden>
        </label>
        <button type="button" class="btn btn-primary" id="chatfSend" aria-label="Enviar"><i class="bi bi-send"></i></button>
    </div>
</section>
<script>
(() => {
    const urls = { list: @json(route('chat.conversations')), unread: @json(route('chat.unread')), direct: @json(route('chat.direct')) };
    const token = @json(csrf_token());
    const $ = (id) => document.getElementById(id);
    const panel = $('chatfPanel'), body = $('chatfBody'), launcher = $('chatfLauncher'), count = $('chatfCount');
    const text = $('chatfText'), file = $('chatfFile'), people = $('chatfPeople');
    const json = { 'Accept': 'application/json' };
    let current = null, lastId = 0, busy = false, peopleLoaded = false;

    const setCount = (n) => { count.hidden = !n; count.textContent = n > 99 ? '99+' : n; };
    const empty = (message) => { body.replaceChildren(Object.assign(document.createElement('p'), { textContent: message, style: 'color:#6b7280;text-align:center;margin:20px 0;' })); };

    async function loadList() {
        const data = await fetch(urls.list + (peopleLoaded ? '' : '?personas=1'), { headers: json }).then((r) => r.ok ? r.json() : null).catch(() => null);
        if (!data) return;
        setCount(data.unread);
        if (data.people) {
            peopleLoaded = true;
            data.people.forEach((p) => people.add(new Option(p.name, p.id)));
        }
        if (current || panel.hidden) return;
        if (!data.conversations.length) return empty('Aún no tienes conversaciones. Elige a una persona abajo.');
        body.replaceChildren(...data.conversations.map((c) => {
            const item = document.createElement('button');
            item.type = 'button'; item.className = 'chatf-item';
            const info = document.createElement('span');
            const name = document.createElement('strong');
            name.textContent = (c.group ? '👥 ' : '') + c.title;
            const when = document.createElement('small');
            when.textContent = c.when || 'Sin mensajes';
            info.append(name, when);
            item.append(info);
            if (c.unread) item.append(Object.assign(document.createElement('span'), { className: 'chatf-badge', textContent: c.unread }));
            item.addEventListener('click', () => openConversation(c));
            return item;
        }));
    }

    async function poll() {
        if (!current || busy) return;
        busy = true;
        try {
            const data = await fetch(current.poll + '?despues=' + lastId, { headers: json }).then((r) => r.ok ? r.json() : null);
            if (data && data.last_id) {
                const first = lastId === 0;
                const stick = first || body.scrollHeight - body.scrollTop - body.clientHeight < 80;
                if (first) body.replaceChildren();
                body.insertAdjacentHTML('beforeend', data.html);
                lastId = data.last_id;
                if (stick) body.scrollTop = body.scrollHeight;
            } else if (data && lastId === 0) {
                empty('Escribe el primer mensaje.');
            }
        } catch (e) { /* sin red: se reintenta en el siguiente ciclo */ } finally { busy = false; }
    }

    function openConversation(c) {
        current = c; lastId = 0;
        localStorage.setItem('chatf-conv', JSON.stringify(c));
        $('chatfTitle').textContent = c.title;
        $('chatfFull').href = c.url;
        $('chatfBack').hidden = false; $('chatfCompose').hidden = false; $('chatfNew').hidden = true;
        empty('Cargando…');
        poll().then(() => { text.focus(); refreshCount(); });
    }

    function showList() {
        current = null;
        localStorage.removeItem('chatf-conv');
        $('chatfTitle').textContent = 'Chat';
        $('chatfFull').href = @json(route('chat.index'));
        $('chatfBack').hidden = true; $('chatfCompose').hidden = true; $('chatfNew').hidden = false;
        loadList();
    }

    function setOpen(open) {
        panel.hidden = !open;
        launcher.setAttribute('aria-expanded', open);
        localStorage.setItem('chatf-open', open ? '1' : '0');
        if (!open) return;
        const saved = JSON.parse(localStorage.getItem('chatf-conv') || 'null');
        saved ? openConversation(saved) : showList();
    }

    const refreshCount = () => fetch(urls.unread, { headers: json }).then((r) => r.ok ? r.json() : null).then((d) => d && setCount(d.unread)).catch(() => {});

    async function send() {
        if (!current || (!text.value.trim() && !file.files.length)) return;
        const fd = new FormData();
        fd.append('_token', token);
        fd.append('body', text.value);
        if (file.files.length) fd.append('attachment', file.files[0]);
        $('chatfSend').disabled = true;
        try {
            const response = await fetch(current.send, { method: 'POST', body: fd, headers: json });
            if (response.ok) {
                text.value = ''; file.value = '';
                await poll();
                body.scrollTop = body.scrollHeight;
            } else {
                const data = await response.json().catch(() => ({}));
                alert(Object.values(data.errors || {}).flat()[0] || 'No se pudo enviar el mensaje.');
            }
        } finally { $('chatfSend').disabled = false; text.focus(); }
    }

    launcher.addEventListener('click', () => setOpen(panel.hidden));
    $('chatfClose').addEventListener('click', () => setOpen(false));
    $('chatfBack').addEventListener('click', showList);
    $('chatfSend').addEventListener('click', send);
    text.addEventListener('keydown', (e) => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } });
    file.addEventListener('change', () => { if (file.files.length) text.placeholder = 'Adjunto: ' + file.files[0].name; });
    people.addEventListener('change', async () => {
        if (!people.value) return;
        const fd = new FormData();
        fd.append('_token', token); fd.append('user_id', people.value);
        const name = people.selectedOptions[0].text;
        people.value = '';
        const data = await fetch(urls.direct, { method: 'POST', body: fd, headers: json }).then((r) => r.ok ? r.json() : null).catch(() => null);
        if (data) {
            const list = await fetch(urls.list, { headers: json }).then((r) => r.json());
            openConversation(list.conversations.find((c) => c.id === data.id) || { id: data.id, title: name });
        }
    });

    // Con la ventana cerrada solo se revisa el contador; abierta, la conversación cada 4 s o la lista cada 15 s.
    setInterval(() => { if (!document.hidden && panel.hidden) refreshCount(); }, 30000);
    setInterval(() => { if (!document.hidden && !panel.hidden && current) poll(); }, 4000);
    setInterval(() => { if (!document.hidden && !panel.hidden && !current) loadList(); }, 15000);
    if (localStorage.getItem('chatf-open') === '1' && window.innerWidth > 600) setOpen(true); else refreshCount();
})();
</script>
@endunless
