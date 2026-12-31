@extends('layouts.app')

@push('head')
<style>
    .tut-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(250px, 1fr)); gap:10px; }
    .tut-card { display:flex; align-items:center; gap:12px; width:100%; padding:12px 14px; border:1px solid var(--line); border-radius:12px; background:#fff; color:inherit; text-align:left; font:inherit; cursor:pointer; }
    .tut-card:hover, .tut-card:focus-visible { border-color:var(--green); background:#f5fff9; }
    .tut-card .bi { color:var(--green); font-size:1.7rem; line-height:1; }
    .tut-card strong { display:block; line-height:1.25; }
    .tut-dialog { width:min(960px, 94vw); padding:14px; border:0; border-radius:14px; box-shadow:0 16px 40px rgba(0,0,0,.35); }
    .tut-dialog::backdrop { background:rgba(15,23,42,.6); }
    .tut-dialog header { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom:10px; }
    .tut-dialog video { display:block; width:100%; max-height:76vh; border-radius:8px; background:#000; }
</style>
@endpush

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Tutoriales</h2>
            <p>Videos cortos, con voz y subtítulos, de lo que puedes hacer con tus permisos.</p>
        </div>
    </div>
    @if($groups->isEmpty())
        <p class="empty-row">Todavía no hay videos para tus permisos.</p>
    @else
        <label for="tutSearch">Buscar</label>
        <input id="tutSearch" type="search" placeholder="Ej. vacaciones, vale, pedido" autocomplete="off">
        <p id="tutEmpty" class="empty-row" hidden>Ningún video coincide.</p>
    @endif
</div>

@foreach($groups as $area => $videos)
    <div class="card" data-tut-group>
        <h3 class="section-title"><i class="bi bi-play-btn"></i> {{ $area }}</h3>
        <div class="tut-grid">
            @foreach($videos as $slug => $video)
                <button type="button" class="tut-card" data-slug="{{ $slug }}" data-title="{{ $video['titulo'] }}" data-src="{{ route('tutorials.video', $slug) }}">
                    <i class="bi bi-play-circle-fill" aria-hidden="true"></i>
                    <span><strong>{{ $video['titulo'] }}</strong><small class="text-muted">{{ intdiv($video['segundos'], 60) }}:{{ str_pad($video['segundos'] % 60, 2, '0', STR_PAD_LEFT) }} min</small></span>
                </button>
            @endforeach
        </div>
    </div>
@endforeach

<dialog class="tut-dialog" id="tutDialog" aria-labelledby="tutTitle">
    <header><h3 id="tutTitle" style="margin:0;"></h3><button type="button" class="btn btn-secondary btn-sm" id="tutClose">Cerrar</button></header>
    <video id="tutVideo" controls playsinline preload="metadata"></video>
</dialog>

@if($canUpload)
    <div class="card">
        <h3 class="section-title"><i class="bi bi-upload"></i> Subir videos</h3>
        <p>Selecciona uno o varios archivos MP4 sin cambiarles el nombre. Si ya existe, se reemplaza. Máximo {{ $maxMb }} MB cada uno.</p>
        <form id="tutUpload" action="{{ route('tutorials.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <label for="tutFiles">Archivos</label>
            <input id="tutFiles" type="file" accept="video/mp4" multiple required>
            <div class="form-actions"><button class="btn btn-primary" type="submit"><i class="bi bi-upload"></i> Subir</button></div>
        </form>
        <ul id="tutLog" role="status"></ul>
        @if($missing)
            <details><summary>Faltan {{ count($missing) }} por subir</summary>
                <ul>@foreach($missing as $slug => $video)<li>{{ $video['titulo'] }} <small class="text-muted">{{ $slug }}.mp4</small></li>@endforeach</ul>
            </details>
        @endif
    </div>
@endif

<script>
    (function () {
        var dialog = document.getElementById('tutDialog'), video = document.getElementById('tutVideo');
        var cards = Array.from(document.querySelectorAll('.tut-card'));
        function open(card, play) {
            document.getElementById('tutTitle').textContent = card.dataset.title;
            video.src = card.dataset.src;
            dialog.showModal();
            if (play) { video.play().catch(function () {}); }
        }
        cards.forEach(function (card) { card.addEventListener('click', function () { open(card, true); }); });
        document.getElementById('tutClose').addEventListener('click', function () { dialog.close(); });
        dialog.addEventListener('click', function (event) { if (event.target === dialog) { dialog.close(); } });
        dialog.addEventListener('close', function () { video.pause(); video.removeAttribute('src'); video.load(); });
        var wanted = new URLSearchParams(location.search).get('video');
        var first = cards.find(function (card) { return card.dataset.slug === wanted; });
        if (first) { open(first, false); }

        var search = document.getElementById('tutSearch');
        function plain(text) { return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); }
        if (search) {
            search.addEventListener('input', function () {
                var words = plain(search.value).split(/\s+/).filter(Boolean), any = false;
                document.querySelectorAll('[data-tut-group]').forEach(function (group) {
                    var visible = false, area = plain(group.querySelector('h3').textContent);
                    group.querySelectorAll('.tut-card').forEach(function (card) {
                        var text = area + ' ' + plain(card.dataset.title);
                        card.hidden = !words.every(function (word) { return text.includes(word); });
                        card.style.display = card.hidden ? 'none' : '';
                        visible = visible || !card.hidden;
                    });
                    group.hidden = !visible;
                    group.style.display = visible ? '' : 'none';
                    any = any || visible;
                });
                document.getElementById('tutEmpty').hidden = any;
            });
        }

        var form = document.getElementById('tutUpload');
        if (!form) { return; }
        var uploading = false;
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (uploading) { return; }
            uploading = true;
            var button = form.querySelector('button[type=submit]'), log = document.getElementById('tutLog'), failed = 0;
            button.disabled = true;
            log.textContent = '';
            for (var file of Array.from(document.getElementById('tutFiles').files)) {
                var line = log.appendChild(document.createElement('li'));
                line.textContent = file.name + ': subiendo…';
                var data = new FormData();
                data.append('_token', form.querySelector('[name=_token]').value);
                data.append('video', file);
                try {
                    var response = await fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json' }, body: data });
                    var body = await response.json().catch(function () { return {}; });
                    if (!response.ok) { throw new Error(body.message || 'error ' + response.status); }
                    line.textContent = file.name + ': listo';
                } catch (error) {
                    failed++;
                    line.textContent = file.name + ': no se subió. ' + error.message;
                }
            }
            uploading = false;
            button.disabled = false;
            if (!failed) { location.href = @json(route('tutorials.index')); }
        });
    })();
</script>
@endsection
