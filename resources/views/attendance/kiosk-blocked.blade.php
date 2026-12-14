<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Checador</title>
    <link rel="icon" type="image/png" href="@publicAsset('images/favicon.png')">
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: Arial, Helvetica, sans-serif; background: #1f2a24; color: #fff; text-align: center; padding: 20px; box-sizing: border-box; }
        .box { max-width: 460px; }
        img { height: 70px; margin-bottom: 20px; }
        p { font-size: 1.2rem; line-height: 1.5; }
        button { font-size: 1.2rem; padding: 14px 28px; border: 0; border-radius: 8px; background: #2f7a3a; color: #fff; cursor: pointer; }
    </style>
</head>
<body>
    <div class="box">
        <img src="@publicAsset('images/logo_marca.png')" alt="MARCA">
        <p>{{ $message }}</p>
        @isset($token)
            <form method="POST" action="{{ route('attendance.kiosk.activate.store', $token) }}">
                @csrf
                <button type="submit">Activar este dispositivo</button>
            </form>
        @endisset
    </div>
</body>
</html>
