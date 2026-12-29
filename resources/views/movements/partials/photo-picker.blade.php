{{-- Varias fotos por campo. $field = nombre del input, $kind = tipo en MovementPhoto, $title, $hint, $camera = abrir la cámara
     directamente. Con $movement (edición) muestra las guardadas, con opción de quitarlas al guardar. --}}
@php($limit = \App\Models\MovementPhoto::LIMITS[$kind])
<div style="grid-column: 1/-1;" class="photo-picker" data-max="{{ $limit }}">
    <label for="{{ $field }}">{{ $title }}</label>
    @isset($movement)
        <div class="photo-picker-list">
            @forelse($movement->photosOf($kind) as $photo)
                <div class="photo-picker-item">
                    <a href="{{ route('movements.photos.show', [$movement, $photo]) }}" target="_blank" rel="noopener" title="Ver foto completa"><img src="{{ route('movements.photos.show', [$movement, $photo]) }}" alt="{{ $title }}: foto {{ $loop->iteration }}" loading="lazy"></a>
                    <label class="photo-picker-remove"><input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}" @checked(in_array($photo->id, old('remove_photos', [])))> Quitar</label>
                </div>
            @empty
                <span class="form-hint">Sin fotos guardadas.</span>
            @endforelse
        </div>
    @endisset
    <input id="{{ $field }}" name="{{ $field }}[]" type="file" accept="image/*" multiple @if($camera ?? false) capture="environment" @endif class="photo-picker-input">
    <label for="{{ $field }}" class="btn btn-secondary photo-picker-btn"><i class="bi bi-camera"></i> <span>Agregar foto</span></label>
    <button type="button" class="btn btn-secondary photo-picker-btn photo-picker-webcam" hidden><i class="bi bi-webcam"></i> <span>Usar cámara de la PC</span></button>
    <div class="photo-picker-list photo-picker-new"></div>
    <div class="form-hint">{{ $hint }} Hasta {{ $limit }} fotos.@isset($movement) Las que marques en «Quitar» se borran al guardar.@endisset</div>
</div>
@once
    @push('scripts')
    <dialog id="webcamDialog" class="webcam-dialog" aria-labelledby="webcamTitle">
        <h3 id="webcamTitle">Tomar foto con la cámara</h3>
        <label id="webcamChoice" hidden>Cámara <select id="webcamSelect"></select></label>
        <video id="webcamVideo" autoplay playsinline muted></video>
        <p id="webcamStatus" role="status" aria-live="polite"></p>
        <div class="webcam-actions">
            <button type="button" class="btn btn-primary" id="webcamShot" disabled><i class="bi bi-camera"></i> Tomar foto</button>
            <button type="button" class="btn btn-secondary" id="webcamClose">Listo</button>
        </div>
    </dialog>
    <style>
        .photo-picker-webcam[hidden] { display:none; }
        .webcam-dialog { width:min(760px, 94vw); border:0; border-radius:14px; padding:18px; }
        .webcam-dialog::backdrop { background:rgba(0,0,0,.6); }
        .webcam-dialog h3 { margin:0 0 10px; }
        .webcam-dialog video { display:block; width:100%; max-height:58vh; margin-top:10px; background:#111; border-radius:10px; }
        .webcam-dialog p { min-height:1.5em; margin:10px 0; }
        .webcam-actions { display:flex; gap:10px; flex-wrap:wrap; }
        .photo-picker { position:relative; }
        .photo-picker-input { position:absolute; width:1px; height:1px; opacity:0; }
        .photo-picker-input:focus-visible + .photo-picker-btn { outline:2px solid currentColor; outline-offset:2px; }
        .photo-picker-btn { display:inline-flex; align-items:center; gap:8px; padding:12px 18px; font-size:1.05rem; margin:4px 0; }
        .photo-picker-list { display:flex; flex-wrap:wrap; gap:10px; margin:6px 0; }
        .photo-picker-list:empty { display:none; }
        .photo-picker-item { position:relative; width:150px; }
        .photo-picker-item img { display:block; width:150px; height:115px; object-fit:cover; border-radius:10px; border:1px solid #d5ddd8; }
        .photo-picker-item:has(input:checked) img { opacity:.35; }
        .photo-picker-remove { display:flex; align-items:center; gap:6px; margin:4px 0 0; font-weight:500; cursor:pointer; }
        .photo-picker-remove input { width:auto; }
        .photo-picker-x { position:absolute; top:4px; right:4px; width:32px; height:32px; border:0; border-radius:50%; background:rgba(0,0,0,.65); color:#fff; font-size:1.2rem; line-height:1; cursor:pointer; }
    </style>
    <script>
        // Cada toma se suma a las anteriores (el navegador, por sí solo, las reemplaza).
        (function () {
            var chosen = new WeakMap();

            function sync(input) {
                var dt = new DataTransfer();
                chosen.get(input).forEach(function (file) { dt.items.add(file); });
                input.files = dt.files;
            }

            function render(input) {
                var list = input.closest('.photo-picker').querySelector('.photo-picker-new');
                list.querySelectorAll('img').forEach(function (img) { URL.revokeObjectURL(img.src); });
                list.innerHTML = '';
                chosen.get(input).forEach(function (file, index) {
                    var item = document.createElement('div');
                    item.className = 'photo-picker-item';
                    var img = document.createElement('img');
                    img.src = URL.createObjectURL(file);
                    img.alt = 'Foto nueva ' + (index + 1);
                    var remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'photo-picker-x';
                    remove.textContent = '×';
                    remove.setAttribute('aria-label', 'Quitar foto nueva ' + (index + 1));
                    remove.addEventListener('click', function () {
                        chosen.get(input).splice(index, 1);
                        sync(input);
                        render(input);
                    });
                    item.append(img, remove);
                    list.appendChild(item);
                });
            }

            // No se puede guardar mientras se reducen las fotos: se subirían las originales, mucho más pesadas.
            function busy(form, delta) {
                form.photosPending = (form.photosPending || 0) + delta;
                form.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = form.photosPending > 0; });
            }

            function limitOf(input) { return Number(input.closest('.photo-picker').dataset.max); }

            function add(input, files) {
                var max = limitOf(input);
                if (!chosen.has(input)) { chosen.set(input, []); }
                busy(input.form, 1);
                return Promise.all(files.map(function (file) {
                    return new Promise(function (resolve) { window.resizePhoto(file, resolve); });
                })).then(function (ready) {
                    var all = chosen.get(input).concat(ready);
                    chosen.set(input, all.slice(0, max));
                    sync(input);
                    render(input);
                    busy(input.form, -1);
                    if (all.length > max) { alert('Se permiten hasta ' + max + ' fotos; las demás no se agregaron.'); }
                });
            }

            document.addEventListener('change', function (event) {
                var input = event.target;
                if (!input.matches('.photo-picker-input')) { return; }
                try { new DataTransfer(); } catch (e) { return; } // navegador antiguo: se sube la selección tal cual
                add(input, Array.from(input.files));
            });

            // Cámara conectada a la PC. En tablet y celular no hace falta: «Agregar foto» ya abre la suya.
            var dialog = document.getElementById('webcamDialog');
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !dialog.showModal || !matchMedia('(hover: hover) and (pointer: fine)').matches) { return; }
            var CAMERA = 'movimientos_camara';
            var video = document.getElementById('webcamVideo');
            var select = document.getElementById('webcamSelect');
            var status = document.getElementById('webcamStatus');
            var shot = document.getElementById('webcamShot');
            var stream = null;
            var target = null;
            var attempt = 0;

            function stop() {
                attempt++; // descarta una cámara que todavía estuviera abriendo
                if (stream) { stream.getTracks().forEach(function (track) { track.stop(); }); stream = null; }
                video.srcObject = null;
                shot.disabled = true;
            }

            function showCount() {
                var count = (chosen.get(target) || []).length;
                shot.disabled = !stream || count >= limitOf(target);
                status.textContent = count >= limitOf(target) ? 'Ya están las ' + count + ' fotos permitidas.' : count + ' de ' + limitOf(target) + ' fotos.';
            }

            function open(deviceId) {
                var size = { width: { ideal: 1600 }, height: { ideal: 1200 } };
                return navigator.mediaDevices.getUserMedia({ audio: false, video: Object.assign(deviceId ? { deviceId: { exact: deviceId } } : {}, size) });
            }

            async function start() {
                stop();
                var mine = attempt;
                status.textContent = 'Abriendo la cámara…';
                try {
                    var saved = localStorage.getItem(CAMERA);
                    var opened = await open(saved).catch(function (error) {
                        // La cámara elegida ya no está conectada: se usa otra.
                        if (!saved || (error.name !== 'OverconstrainedError' && error.name !== 'NotFoundError')) { throw error; }
                        localStorage.removeItem(CAMERA);
                        return open(null);
                    });
                    if (mine !== attempt) { opened.getTracks().forEach(function (track) { track.stop(); }); return; }
                    stream = opened;
                    video.srcObject = stream;
                    var current = stream.getVideoTracks()[0].getSettings().deviceId;
                    var cameras = (await navigator.mediaDevices.enumerateDevices()).filter(function (device) { return device.kind === 'videoinput'; });
                    if (mine !== attempt) { return; }
                    select.replaceChildren.apply(select, cameras.map(function (device, i) {
                        return new Option(device.label || 'Cámara ' + (i + 1), device.deviceId, false, device.deviceId === current);
                    }));
                    document.getElementById('webcamChoice').hidden = cameras.length < 2;
                    showCount();
                } catch (error) {
                    if (mine !== attempt) { return; }
                    status.textContent = error.name === 'NotAllowedError' ? 'El navegador no tiene permiso para usar la cámara. Permítelo en el candado junto a la dirección y vuelve a intentar.'
                        : error.name === 'NotFoundError' ? 'No se encontró ninguna cámara conectada a esta computadora.'
                        : 'No se pudo abrir la cámara. Revisa que esté conectada y que otro programa no la esté usando.';
                }
            }

            document.querySelectorAll('.photo-picker-webcam').forEach(function (button) {
                button.hidden = false;
                button.addEventListener('click', function () {
                    target = button.closest('.photo-picker').querySelector('.photo-picker-input');
                    dialog.showModal();
                    start();
                });
            });
            select.addEventListener('change', function () { localStorage.setItem(CAMERA, select.value); start(); });
            shot.addEventListener('click', function () {
                if (!video.videoWidth) { return; }
                shot.disabled = true;
                var input = target;
                var canvas = document.createElement('canvas');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                busy(input.form, 1);
                canvas.toBlob(function (blob) {
                    (blob ? add(input, [new File([blob], 'camara.jpg', { type: 'image/jpeg' })]) : Promise.resolve()).then(function () {
                        busy(input.form, -1);
                        if (dialog.open) { showCount(); }
                    });
                }, 'image/jpeg', 0.85);
            });
            document.getElementById('webcamClose').addEventListener('click', function () { dialog.close(); });
            dialog.addEventListener('close', stop); // también al salir con Esc
        })();
    </script>
    @endpush
@endonce
@include('partials.photo-resize-script')
