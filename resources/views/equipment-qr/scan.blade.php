<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Escáner de equipos</title>
    <link rel="manifest" href="{{ route('equipment-qr.manifest') }}">
    <meta name="theme-color" content="#0f6b4a">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Escáner">
    <link rel="apple-touch-icon" href="{{ asset('public/images/escaner-192.png') }}">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; height: 100%; background: #0b1f17; color: #fff; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }
        .scan { display: flex; flex-direction: column; height: 100%; padding: env(safe-area-inset-top) 16px env(safe-area-inset-bottom); }
        .scan header { padding: 14px 0 10px; text-align: center; }
        .scan header strong { display: block; font-size: 1.1rem; }
        .scan header small { color: #9fc4b3; }
        .viewer { position: relative; flex: 1; min-height: 0; border-radius: 16px; overflow: hidden; background: #000; }
        .viewer video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .viewer .frame { position: absolute; inset: 50% auto auto 50%; width: 62vmin; height: 62vmin; transform: translate(-50%, -50%); border: 3px solid rgba(255,255,255,.85); border-radius: 18px; box-shadow: 0 0 0 9999px rgba(0,0,0,.35); }
        .msg { min-height: 2.6em; margin: 12px 0 6px; text-align: center; font-size: .95rem; }
        .msg.error { color: #ffb4a8; }
        button, .manual input { width: 100%; padding: 14px; border: 0; border-radius: 12px; font-size: 1rem; font-weight: 700; }
        button { background: #1f9d6b; color: #fff; }
        .manual { display: flex; gap: 8px; margin: 8px 0 14px; }
        .manual input { flex: 1; font-weight: 400; background: #fff; color: #111; }
        .manual button { width: auto; padding: 14px 18px; background: #2c4a3d; }
    </style>
</head>
<body>
<main class="scan">
    <header>
        <strong>Escáner de equipos</strong>
        <small>Apunta la cámara al QR pegado en el equipo</small>
    </header>
    <div class="viewer">
        <video id="video" playsinline muted></video>
        <div class="frame"></div>
    </div>
    <div class="msg" id="msg">Abriendo la cámara…</div>
    <button type="button" id="retry" hidden>Volver a abrir la cámara</button>
    <form class="manual" id="manual">
        <input id="clave" placeholder="O escribe la clave (ej. SC-03)" autocomplete="off" autocapitalize="characters">
        <button type="submit">Ir</button>
    </form>
</main>
<script src="{{ asset('public/vendor/jsqr/jsQR.js') }}"></script>
<script>
(function () {
    var base = @json(url('/mantenimiento/equipo')) + '/';
    var video = document.getElementById('video');
    var msg = document.getElementById('msg');
    var retry = document.getElementById('retry');
    var canvas = document.createElement('canvas');
    var ctx = canvas.getContext('2d', { willReadFrequently: true });
    var stream = null;
    var done = false;

    function say(text, isError) { msg.textContent = text; msg.className = 'msg' + (isError ? ' error' : ''); }

    // QR nuevos (…/mantenimiento/equipo/CLAVE), QR viejos de Equipos (…/unidades/CLAVE) o solo la clave.
    function target(text) {
        text = (text || '').trim();
        var m = text.match(/\/mantenimiento\/equipo\/([^/?#]+)/) || text.match(/\/(?:unidades|empleados)\/([^/?#]+)/);
        if (m) { return base + m[1]; }
        if (/^https?:\/\//i.test(text)) { return null; }
        return text && text.length <= 60 ? base + encodeURIComponent(text) : null;
    }

    function go(text) {
        var url = target(text);
        if (!url) { say('Ese QR no es de un equipo: ' + text.slice(0, 80), true); return false; }
        done = true;
        say('Abriendo equipo…');
        if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); }
        window.location.href = url;
        return true;
    }

    function tick() {
        if (done) { return; }
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            var scale = Math.min(1, 640 / video.videoWidth);
            canvas.width = Math.round(video.videoWidth * scale);
            canvas.height = Math.round(video.videoHeight * scale);
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            var code = jsQR(ctx.getImageData(0, 0, canvas.width, canvas.height).data, canvas.width, canvas.height, { inversionAttempts: 'dontInvert' });
            if (code && code.data && go(code.data)) { return; }
        }
        requestAnimationFrame(tick);
    }

    function start() {
        retry.hidden = true;
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            say('Este navegador no permite usar la cámara aquí. Escribe la clave del equipo.', true);
            return;
        }
        say('Abriendo la cámara…');
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false }).then(function (s) {
            stream = s;
            video.srcObject = s;
            return video.play();
        }).then(function () {
            say('Buscando QR…');
            requestAnimationFrame(tick);
        }).catch(function () {
            say('No se pudo abrir la cámara. Da permiso de cámara al navegador o escribe la clave.', true);
            retry.hidden = false;
        });
    }

    retry.addEventListener('click', start);
    document.getElementById('manual').addEventListener('submit', function (e) {
        e.preventDefault();
        go(document.getElementById('clave').value);
    });
    start();
})();
</script>
</body>
</html>
