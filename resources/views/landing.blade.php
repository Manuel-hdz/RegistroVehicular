<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Concreto Lanzado de Fresnillo MARCA · Concreto lanzado y premezclado para minería</title>
    <meta name="description" content="Concreto Lanzado de Fresnillo MARCA: producción, aplicación y comercialización de concreto lanzado y premezclado, y desarrollo de obra minera en Fresnillo, Zacatecas, desde 2002.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" type="image/png" href="@publicAsset('images/favicon.png')">
    <link rel="apple-touch-icon" href="@publicAsset('images/apple-touch-icon.png')">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green-900:#033624; --green-700:#0c7c58; --green-500:#1e9b71; --amber:#f2b632; --ink:#16231d; --muted:#5b6b63; --line:#e3e9e6; }
        * { box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { margin:0; font-family:'Manrope', system-ui, sans-serif; color:var(--ink); background:#f6f8f7; line-height:1.6; }
        a { color:inherit; }
        .wrap { width:min(1120px, 100% - 40px); margin:0 auto; }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:12px 22px; border-radius:999px; font-weight:700; text-decoration:none; transition:transform .15s, box-shadow .15s; }
        .btn:hover { transform:translateY(-1px); box-shadow:0 8px 20px rgba(0,0,0,.18); }
        .btn-amber { background:var(--amber); color:#2a1d00; }
        .btn-ghost { border:1px solid rgba(255,255,255,.45); color:#fff; }
        .btn-green { background:var(--green-700); color:#fff; }

        header.top { position:sticky; top:0; z-index:10; background:rgba(3,54,36,.92); backdrop-filter:blur(8px); color:#fff; }
        header.top .wrap { display:flex; align-items:center; justify-content:space-between; gap:16px; padding:12px 0; }
        .brand { display:flex; align-items:center; gap:10px; font-weight:800; text-decoration:none; }
        .brand img { height:44px; }
        .brand small { display:block; font-weight:500; font-size:.72rem; opacity:.75; letter-spacing:.06em; text-transform:uppercase; }
        nav.links { display:flex; align-items:center; gap:22px; font-weight:600; font-size:.92rem; }
        nav.links a:not(.btn) { text-decoration:none; opacity:.85; }
        nav.links a:not(.btn):hover { opacity:1; }
        nav.links .btn { padding:9px 18px; }

        .hero { position:relative; color:#fff; background:
            radial-gradient(circle at 85% 20%, rgba(242,182,50,.22), transparent 40%),
            linear-gradient(135deg, var(--green-900), var(--green-700) 60%, var(--green-500)); overflow:hidden; }
        .hero::after { content:""; position:absolute; inset:auto -10% -60px -10%; height:120px; background:#f6f8f7; transform:skewY(-3deg); }
        .hero .wrap { position:relative; z-index:1; padding:96px 0 130px; display:grid; grid-template-columns:1.25fr .75fr; gap:40px; align-items:center; }
        .eyebrow { display:inline-flex; align-items:center; gap:8px; padding:7px 14px; border-radius:999px; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.2); font-size:.76rem; font-weight:800; letter-spacing:.1em; text-transform:uppercase; }
        .hero-logo { display:block; width:min(300px, 70%); height:auto; margin-bottom:22px; }
        .hero h1 { font-size:clamp(2.2rem, 4.4vw, 3.6rem); line-height:1.05; margin:18px 0 16px; }
        .hero h1 span { color:var(--amber); }
        .hero p.lead { font-size:1.1rem; max-width:36rem; opacity:.88; margin:0 0 28px; }
        .hero .actions { display:flex; flex-wrap:wrap; gap:12px; }
        .hero-card { background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.18); border-radius:20px; padding:26px; display:grid; gap:18px; }
        .hero-card div strong { display:block; font-size:2.1rem; line-height:1; color:var(--amber); }
        .hero-card div span { opacity:.85; font-size:.95rem; }

        section { padding:72px 0; }
        .section-head { max-width:40rem; margin-bottom:36px; }
        .section-head .tag { color:var(--green-700); font-weight:800; font-size:.78rem; letter-spacing:.12em; text-transform:uppercase; }
        .section-head h2 { font-size:clamp(1.7rem, 3vw, 2.4rem); line-height:1.15; margin:8px 0 10px; }
        .section-head p { color:var(--muted); margin:0; }

        .services { display:grid; grid-template-columns:repeat(3, 1fr); gap:20px; }
        .service { background:#fff; border:1px solid var(--line); border-radius:18px; padding:28px; }
        .service i { display:inline-grid; place-items:center; width:52px; height:52px; border-radius:14px; background:#e6f4ee; color:var(--green-700); font-size:1.5rem; }
        .service h3 { margin:16px 0 8px; font-size:1.15rem; }
        .service p { margin:0; color:var(--muted); }

        .split { display:grid; grid-template-columns:1fr 1fr; gap:48px; align-items:center; }
        .pillars { display:grid; gap:14px; }
        .pillar { display:flex; gap:14px; background:#fff; border:1px solid var(--line); border-radius:16px; padding:18px; }
        .pillar i { color:var(--green-700); font-size:1.4rem; }
        .pillar strong { display:block; }
        .pillar span { color:var(--muted); font-size:.95rem; }
        .band { background:var(--green-900); color:#fff; border-radius:24px; padding:40px; }
        .band h3 { font-size:1.6rem; margin:0 0 12px; }
        .band p { opacity:.85; margin:0 0 10px; }

        .cta { text-align:center; background:linear-gradient(135deg, var(--green-700), var(--green-500)); color:#fff; border-radius:24px; padding:52px 24px; }
        .cta h2 { margin:0 0 10px; font-size:clamp(1.6rem, 3vw, 2.2rem); }
        .cta p { margin:0 auto 24px; max-width:34rem; opacity:.9; }

        footer { background:#0b1a14; color:rgba(255,255,255,.75); padding:36px 0; font-size:.92rem; }
        footer .wrap { display:flex; flex-wrap:wrap; justify-content:space-between; gap:16px; }
        footer strong { color:#fff; }

        @media (max-width: 860px) {
            .hero .wrap, .split { grid-template-columns:1fr; }
            .services { grid-template-columns:1fr; }
            nav.links a:not(.btn) { display:none; }
            .hero .wrap { padding:64px 0 110px; }
        }
    </style>
</head>
<body>
@php($systemUrl = auth()->check() ? route('public.dashboard') : route('login'))
@php($systemLabel = auth()->check() ? 'Ir al sistema' : 'Iniciar sesión')

<header class="top">
    <div class="wrap">
        <a class="brand" href="{{ url('/') }}">
            <img src="@publicAsset('images/logo_marca.png')" alt="MARCA Shotcrete">
            <span>Concreto Lanzado de Fresnillo<small>MARCA</small></span>
        </a>
        <nav class="links">
            <a href="#servicios">Servicios</a>
            <a href="#empresa">Empresa</a>
            <a href="#contacto">Contacto</a>
            <a class="btn btn-amber" href="{{ $systemUrl }}"><i class="bi bi-box-arrow-in-right"></i> {{ $systemLabel }}</a>
        </nav>
    </div>
</header>

<main>
    <section class="hero">
        <div class="wrap">
            <div>
                <img class="hero-logo" src="@publicAsset('images/logo_marca.png')" alt="MARCA Shotcrete">
                <span class="eyebrow"><i class="bi bi-geo-alt"></i> Fresnillo, Zacatecas · desde 2002</span>
                <h1>Concreto lanzado para la <span>minería</span> que no se detiene.</h1>
                <p class="lead">Producimos, aplicamos y comercializamos concreto lanzado y premezclado, y desarrollamos obra minera con equipo especializado y personal capacitado.</p>
                <div class="actions">
                    <a class="btn btn-amber" href="#servicios"><i class="bi bi-grid"></i> Conoce nuestros servicios</a>
                    <a class="btn btn-ghost" href="{{ $systemUrl }}"><i class="bi bi-person-lock"></i> {{ $systemLabel }}</a>
                </div>
            </div>
            <div class="hero-card">
                <div><strong>2002</strong><span>año en que iniciamos operaciones en Fresnillo</span></div>
                <div><strong>Vía húmeda</strong><span>especialistas en aplicación de concreto lanzado</span></div>
                <div><strong>Laboratorio</strong><span>propio para el diseño y control de nuestras mezclas</span></div>
            </div>
        </div>
    </section>

    <section id="servicios">
        <div class="wrap">
            <div class="section-head">
                <span class="tag">Servicios</span>
                <h2>Soluciones de concreto para obra subterránea y la ciudad</h2>
                <p>Del diseño de la mezcla a su colocación en el frente: un solo proveedor responsable de todo el proceso.</p>
            </div>
            <div class="services">
                <article class="service">
                    <i class="bi bi-bricks"></i>
                    <h3>Concreto lanzado</h3>
                    <p>Aplicación por vía húmeda para sostenimiento y revestimiento de obras mineras, con equipo especializado de alto desempeño.</p>
                </article>
                <article class="service">
                    <i class="bi bi-truck"></i>
                    <h3>Concreto premezclado</h3>
                    <p>Suministro de concreto premezclado para obra en la ciudad y en mina, con mezclas diseñadas y controladas en nuestro laboratorio.</p>
                </article>
                <article class="service">
                    <i class="bi bi-minecart-loaded"></i>
                    <h3>Desarrollo de obra minera</h3>
                    <p>Ejecución de obra minera con personal capacitado, equipo propio y un enfoque permanente en la seguridad.</p>
                </article>
            </div>
        </div>
    </section>

    <section id="empresa" style="padding-top:0;">
        <div class="wrap split">
            <div class="band">
                <h3>Más de dos décadas en el corazón minero de Zacatecas</h3>
                <p>Desde 2002 acompañamos a la industria minera con concreto de calidad y aplicación especializada.</p>
                <p>Nuestro compromiso es producir, aplicar y comercializar concreto lanzado y premezclado, así como desarrollar obra minera, con el trabajo bien hecho como sello.</p>
            </div>
            <div class="pillars">
                <div class="pillar"><i class="bi bi-shield-check"></i><div><strong>Seguridad primero</strong><span>Cada frente de trabajo se planea y ejecuta cuidando a nuestra gente y a la de nuestros clientes.</span></div></div>
                <div class="pillar"><i class="bi bi-patch-check"></i><div><strong>Calidad controlada</strong><span>Diseñamos y verificamos nuestras mezclas en laboratorio propio.</span></div></div>
                <div class="pillar"><i class="bi bi-gear-wide-connected"></i><div><strong>Equipo especializado</strong><span>Flota y equipo de lanzado mantenidos con un programa de mantenimiento preventivo.</span></div></div>
                <div class="pillar"><i class="bi bi-people"></i><div><strong>Gente de la región</strong><span>Un equipo de Fresnillo con experiencia en obra subterránea.</span></div></div>
            </div>
        </div>
    </section>

    <section style="padding-top:0;">
        <div class="wrap">
            <div class="cta">
                <h2>¿Formas parte del equipo MARCA?</h2>
                <p>Entra a la plataforma interna para registrar y consultar la operación: vehículos, mantenimiento, almacén, compras y más.</p>
                <a class="btn btn-amber" href="{{ $systemUrl }}"><i class="bi bi-box-arrow-in-right"></i> {{ $systemLabel }}</a>
            </div>
        </div>
    </section>
</main>

<footer id="contacto">
    <div class="wrap">
        <div><strong>Concreto Lanzado de Fresnillo MARCA, S.A. de C.V.</strong><br>Av. Enrique Estrada #755, Las Américas, Fresnillo, Zac.</div>
        <div>© {{ date('Y') }} Concreto Lanzado de Fresnillo MARCA</div>
    </div>
</footer>
</body>
</html>
