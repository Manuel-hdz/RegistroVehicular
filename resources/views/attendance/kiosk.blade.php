<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Checador · {{ $device->name }}</title>
    <link rel="icon" type="image/png" href="@publicAsset('images/favicon.png')">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: Arial, Helvetica, sans-serif; background: #1f2a24; color: #fff; display: flex; flex-direction: column; align-items: center; padding: 16px; }
        header { display: flex; align-items: center; justify-content: space-between; width: 100%; max-width: 760px; }
        header img { height: 48px; }
        header small { color: #b7c9bd; text-align: right; }
        #clock { font-size: clamp(3rem, 14vw, 6rem); font-weight: bold; letter-spacing: .04em; margin: 18px 0 0; font-variant-numeric: tabular-nums; }
        #date { color: #b7c9bd; font-size: 1.2rem; margin-bottom: 18px; }
        form { width: 100%; max-width: 420px; }
        label { display: block; font-size: 1rem; color: #b7c9bd; margin-bottom: 6px; }
        input { width: 100%; font-size: 2.2rem; padding: 12px 16px; border-radius: 10px; border: 2px solid #2f7a3a; text-align: center; letter-spacing: .1em; }
        button { width: 100%; margin-top: 10px; font-size: 1.4rem; padding: 14px; border: 0; border-radius: 10px; background: #2f7a3a; color: #fff; }
        #result { margin-top: 22px; width: 100%; max-width: 560px; min-height: 180px; border-radius: 14px; padding: 16px; display: none; align-items: center; gap: 16px; }
        #result.ok { display: flex; background: #e8f5ea; color: #14381c; }
        #result.error { display: flex; background: #fbe3e3; color: #6b1111; }
        #result.offline { display: flex; background: #fff4d6; color: #5c4400; }
        #result img { width: 120px; height: 160px; object-fit: cover; border-radius: 8px; background: #ccc; }
        #result img[hidden] { display: none; }
        #result strong { display: block; font-size: 1.6rem; margin-bottom: 6px; }
        #result .name { font-size: 1.3rem; }
        #result .time { font-size: 1.1rem; margin-top: 6px; }
        #pending { margin-top: 14px; color: #ffd36b; display: none; }
        #camera { position: relative; margin-bottom: 14px; text-align: center; }
        #camera video { width: 220px; height: 165px; object-fit: cover; border-radius: 10px; background: #111; transform: scaleX(-1); display: block; margin: 0 auto; }
        #camera video[hidden] { display: none; }
        #camWarning { color: #ffd36b; font-size: .95rem; display: none; max-width: 420px; }
        #camConfig { background: transparent; border: 1px solid #567; color: #b7c9bd; font-size: .85rem; padding: 4px 10px; width: auto; margin-top: 6px; border-radius: 6px; }
        #camSelect { display: none; margin-top: 6px; font-size: 1rem; padding: 6px; max-width: 320px; }
    </style>
</head>
<body>
    <header>
        <img src="@publicAsset('images/logo_marca.png')" alt="MARCA">
        <small>Checador<br>{{ $device->name }}</small>
    </header>

    <div id="clock">--:--:--</div>
    <div id="date"></div>

    <div id="camera">
        <video id="video" autoplay playsinline muted hidden></video>
        <div id="camWarning">Cámara no disponible: las checadas se registran sin foto. Revisa el permiso de cámara del navegador.</div>
        <button id="camConfig" type="button" hidden>Cambiar cámara</button><br>
        <select id="camSelect" aria-label="Cámara"></select>
    </div>

    <form id="punchForm" autocomplete="off">
        <label for="numero">Número de empleado</label>
        <input id="numero" name="numero" inputmode="numeric" maxlength="50" autofocus required>
        <button type="submit">Checar</button>
    </form>

    <div id="result" role="status" aria-live="assertive">
        <img id="photo" alt="" hidden>
        <div>
            <strong id="title"></strong>
            <div class="name" id="name"></div>
            <div class="time" id="time"></div>
        </div>
    </div>
    <div id="pending"></div>

    <script>
        (function () {
            var url = @json(route('attendance.kiosk.punch'));
            var QUEUE = 'checador_cola';
            var input = document.getElementById('numero');
            var result = document.getElementById('result');
            var hideTimer = null;
            var flushing = false;
            var CAMERA = 'checador_camara';
            var video = document.getElementById('video');
            var camSelect = document.getElementById('camSelect');
            var stream = null;

            // Cámara: la elegida en este dispositivo (PC con webcam) o la frontal (tableta o celular).
            async function startCamera() {
                if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
                var chosen = localStorage.getItem(CAMERA);
                var size = { width: { ideal: 640 }, height: { ideal: 480 } };
                try {
                    try {
                        stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: Object.assign(chosen ? { deviceId: { exact: chosen } } : { facingMode: 'user' }, size) });
                    } catch (e) {
                        if (!chosen) { throw e; }
                        localStorage.removeItem(CAMERA); // la cámara elegida ya no está conectada
                        stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: Object.assign({ facingMode: 'user' }, size) });
                    }
                    video.srcObject = stream;
                    video.hidden = false;
                    document.getElementById('camWarning').style.display = 'none';
                    var cameras = (await navigator.mediaDevices.enumerateDevices()).filter(function (d) { return d.kind === 'videoinput'; });
                    var current = stream.getVideoTracks()[0].getSettings().deviceId;
                    camSelect.innerHTML = '';
                    cameras.forEach(function (d, i) {
                        var option = new Option(d.label || ('Cámara ' + (i + 1)), d.deviceId, false, d.deviceId === current);
                        camSelect.appendChild(option);
                    });
                    document.getElementById('camConfig').hidden = cameras.length < 2;
                } catch (e) {
                    video.hidden = true;
                    document.getElementById('camWarning').style.display = 'block';
                }
            }

            function snapshot() {
                if (!stream || video.readyState < 2 || !video.videoWidth) { return null; }
                var canvas = document.createElement('canvas');
                canvas.width = 480;
                canvas.height = Math.round(480 * video.videoHeight / video.videoWidth);
                canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                return canvas.toDataURL('image/jpeg', 0.6);
            }

            document.getElementById('camConfig').addEventListener('click', function () {
                camSelect.style.display = camSelect.style.display === 'block' ? 'none' : 'block';
            });
            camSelect.addEventListener('change', function () {
                localStorage.setItem(CAMERA, camSelect.value);
                camSelect.style.display = 'none';
                startCamera().then(function () { input.focus(); });
            });

            function two(n) { return String(n).padStart(2, '0'); }
            function tick() {
                var now = new Date();
                document.getElementById('clock').textContent = two(now.getHours()) + ':' + two(now.getMinutes()) + ':' + two(now.getSeconds());
                var date = now.toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
                document.getElementById('date').textContent = date.charAt(0).toUpperCase() + date.slice(1);
            }
            tick();
            setInterval(tick, 1000);

            function queue() { try { return JSON.parse(localStorage.getItem(QUEUE) || '[]'); } catch (e) { return []; } }
            function saveQueue(items) {
                try {
                    localStorage.setItem(QUEUE, JSON.stringify(items));
                } catch (e) {
                    // Sin espacio: se conservan las checadas y se quitan las fotos de la cola.
                    items.forEach(function (item) { delete item.foto; });
                    localStorage.setItem(QUEUE, JSON.stringify(items));
                }
                var box = document.getElementById('pending');
                box.style.display = items.length ? 'block' : 'none';
                box.textContent = items.length + (items.length === 1 ? ' checada guardada sin conexión; se enviará al volver la señal.' : ' checadas guardadas sin conexión; se enviarán al volver la señal.');
            }

            function show(kind, title, name, time, photo) {
                result.className = kind;
                document.getElementById('title').textContent = title;
                document.getElementById('name').textContent = name || '';
                document.getElementById('time').textContent = time || '';
                var img = document.getElementById('photo');
                img.hidden = !photo;
                if (photo) { img.src = photo; } else { img.removeAttribute('src'); }
                clearTimeout(hideTimer);
                hideTimer = setTimeout(function () { result.className = ''; input.focus(); }, 4000);
            }

            function send(body) {
                var controller = new AbortController();
                var timer = setTimeout(function () { controller.abort(); }, 10000);
                return fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify(body),
                    signal: controller.signal
                }).finally(function () { clearTimeout(timer); });
            }

            // Reenvía las checadas guardadas sin conexión, en orden. Una rechazada (422) se descarta; un error de red detiene el envío.
            async function flush() {
                if (flushing) { return; }
                flushing = true;
                try {
                    var items = queue();
                    while (items.length) {
                        var response;
                        try { response = await send(items[0]); } catch (e) { break; }
                        if (!response.ok && response.status !== 422) { break; }
                        items.shift();
                        saveQueue(items);
                    }
                } finally { flushing = false; }
            }

            document.getElementById('punchForm').addEventListener('submit', async function (event) {
                event.preventDefault();
                var numero = input.value.trim();
                input.value = '';
                if (!numero) { return; }
                var at = Date.now();
                var foto = snapshot();
                try {
                    var response = await send({ numero: numero, foto: foto });
                    var data = await response.json().catch(function () { return {}; });
                    if (response.ok && data.ok) {
                        show('ok', 'CHECADA REGISTRADA', data.nombre, data.fecha + ' ' + data.hora, data.foto || foto);
                        flush();
                        return;
                    }
                    if (response.status === 422 || response.status === 403) {
                        show('error', data.mensaje || 'NO VERIFICADO', 'Número ' + numero, '');
                        return;
                    }
                } catch (e) { /* sin conexión: se guarda abajo */ }
                var items = queue();
                items.push({ numero: numero, en: at, foto: foto });
                saveQueue(items);
                var when = new Date(at);
                show('offline', 'GUARDADA SIN CONEXIÓN', 'Número ' + numero, two(when.getHours()) + ':' + two(when.getMinutes()) + ':' + two(when.getSeconds()), foto);
            });

            document.addEventListener('click', function (event) { if (event.target.tagName !== 'BUTTON' && event.target.tagName !== 'SELECT') { input.focus(); } });
            window.addEventListener('online', flush);
            setInterval(flush, 30000);
            saveQueue(queue());
            flush();
            startCamera();
        })();
    </script>
</body>
</html>
