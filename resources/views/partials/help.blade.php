{{-- Botón "?" con la guía rápida de la pantalla actual (textos en config/ayuda.php). --}}
@php
    $help = collect(config('ayuda.pantallas'))->first(fn ($guide, $routes) => request()->routeIs(...explode('|', $routes))) ?? config('ayuda.general');
    $assistantOn = \App\Models\AppSetting::assistantEnabled();
    $helpAboveChat = auth()->user()?->canUseChat() && ! request()->routeIs('chat.*');
@endphp
<style>
    .helpf-launcher { position: fixed; right: 26px; bottom: {{ $helpAboveChat ? 88 : 20 }}px; z-index: 1890; width: 44px; height: 44px; border-radius: 50%;
        border: 1px solid #cfe8d8; background: #fff; color: #0b5d3b; box-shadow: 0 6px 16px rgba(15, 23, 42, .18); font-size: 1.3rem; cursor: pointer;
        display: flex; align-items: center; justify-content: center; padding: 0; }
    .helpf-launcher:hover, .helpf-launcher[aria-expanded="true"] { background: #0b5d3b; color: #fff; }
    .helpf-panel { position: fixed; right: 20px; bottom: {{ $helpAboveChat ? 142 : 74 }}px; z-index: 1895; width: 330px; max-height: min(70vh, 520px); overflow-y: auto;
        background: #fff; border: 1px solid #d7e8de; border-radius: 14px; box-shadow: 0 16px 36px rgba(15, 23, 42, .22); padding: 14px 16px; font-size: .9rem; color: #1f2937; }
    .helpf-panel h3 { font-size: 1rem; margin: 0; }
    .helpf-panel ol { padding-left: 20px; margin: 8px 0; }
    .helpf-panel li { margin-bottom: 4px; }
    .helpf-panel .helpf-tip { background: #f5fff9; border-left: 3px solid #0b5d3b; padding: 6px 8px; border-radius: 6px; color: #374151; font-size: .85rem; }
    .helpf-ask { margin-top: 10px; border-top: 1px solid #e5efe9; padding-top: 10px; }
    .helpf-ask textarea { width: 100%; resize: vertical; font-size: .9rem; }
    .helpf-answer { white-space: pre-line; background: #f3f4f6; border-radius: 8px; padding: 8px 10px; margin-top: 8px; overflow-wrap: anywhere; }
    @media (max-width: 600px) {
        .helpf-launcher { right: 20px; bottom: {{ $helpAboveChat ? 80 : 14 }}px; }
        .helpf-panel { left: 10px; right: 10px; width: auto; bottom: {{ $helpAboveChat ? 132 : 66 }}px; }
    }
    @media print { .helpf-launcher, .helpf-panel { display: none !important; } }
</style>
<button type="button" class="helpf-launcher" id="helpfLauncher" aria-label="Ayuda de esta pantalla" title="¿Cómo se usa esta pantalla?" aria-expanded="false" aria-controls="helpfPanel">
    <i class="bi bi-question-lg" aria-hidden="true"></i>
</button>
<section class="helpf-panel" id="helpfPanel" role="dialog" aria-labelledby="helpfTitle" hidden>
    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
        <h3 id="helpfTitle"><i class="bi bi-question-circle" aria-hidden="true"></i> {{ $help['titulo'] }}</h3>
        <button type="button" id="helpfClose" aria-label="Cerrar ayuda" style="border:0; background:none; font-size:1.1rem; cursor:pointer; width:auto; padding:0 2px;">✕</button>
    </div>
    <p style="margin:8px 0 0;">{{ $help['que'] }}</p>
    @if(! empty($help['pasos']))
        <ol>
            @foreach($help['pasos'] as $step)<li>{{ $step }}</li>@endforeach
        </ol>
    @endif
    @if(! empty($help['tip']))<p class="helpf-tip"><i class="bi bi-lightbulb" aria-hidden="true"></i> {{ $help['tip'] }}</p>@endif
    @foreach(\App\Support\Tutorials::forCurrentScreen(auth()->user()) as $slug => $tutorial)
        <a href="{{ route('tutorials.index', ['video' => $slug]) }}" style="display:block; margin-top:8px; font-weight:600;"><i class="bi bi-play-btn" aria-hidden="true"></i> Ver video: {{ $tutorial['titulo'] }}</a>
    @endforeach
    @if($assistantOn)
        <div class="helpf-ask">
            <label for="helpfQuestion" style="font-weight:600;">¿Otra duda? Pregúntale al asistente</label>
            <textarea id="helpfQuestion" rows="2" maxlength="500" placeholder="Ej. ¿Cómo cierro una orden de trabajo?"></textarea>
            <button type="button" class="btn btn-sm btn-primary" id="helpfAsk" style="margin-top:6px;">Preguntar</button>
            <div class="helpf-answer" id="helpfAnswer" role="status" hidden></div>
            <p style="margin:6px 0 0; font-size:.75rem; color:#6b7280;">Responde una IA externa con base en los manuales y puede equivocarse. No escribas datos personales ni médicos. Sistemas puede ver las preguntas.</p>
        </div>
    @endif
    <p style="margin:8px 0 0; font-size:.78rem; color:#6b7280;">¿Dudas? Escribe a Sistemas: sistemas@clfmarca.com</p>
</section>
<script>
    (function () {
        var launcher = document.getElementById('helpfLauncher');
        var panel = document.getElementById('helpfPanel');
        function toggle(open) {
            panel.hidden = !open;
            launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        launcher.addEventListener('click', function () { toggle(panel.hidden); });
        document.getElementById('helpfClose').addEventListener('click', function () { toggle(false); launcher.focus(); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && !panel.hidden) { toggle(false); } });
        document.addEventListener('click', function (event) {
            if (!panel.hidden && !panel.contains(event.target) && !launcher.contains(event.target)) { toggle(false); }
        });

        var ask = document.getElementById('helpfAsk');
        if (!ask) { return; }
        var question = document.getElementById('helpfQuestion');
        var answer = document.getElementById('helpfAnswer');
        function send() {
            var text = question.value.trim();
            if (ask.disabled) { return; }
            if (text.length < 4) { question.focus(); return; }
            ask.disabled = true;
            answer.hidden = false;
            answer.textContent = 'Buscando en los manuales…';
            fetch(@json(route('assistant.ask')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: JSON.stringify({ question: text, screen: @json($help['titulo']) })
            }).then(function (response) {
                return response.json().then(function (data) {
                    if (response.status === 419 || response.status === 401) { return 'Tu sesión terminó. Recarga la página y vuelve a entrar.'; }
                    if (response.status === 429 && data.message === 'Too Many Attempts.') { return 'Vas muy rápido. Espera un minuto y vuelve a preguntar.'; }
                    return data.answer || data.message;
                });
            }).catch(function () {
                return 'No se pudo enviar la pregunta. Revisa tu conexión e intenta de nuevo.';
            }).then(function (text) {
                answer.textContent = text;
                answer.scrollIntoView({ block: 'nearest' });
                ask.disabled = false;
            });
        }
        ask.addEventListener('click', send);
        question.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); send(); }
        });
    })();
</script>
