<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif Sistema de Administración Integral</title>
    @stack('head-pre')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" type="image/png" href="@publicAsset('images/favicon.png')">
    <link rel="apple-touch-icon" href="@publicAsset('images/apple-touch-icon.png')">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" integrity="sha384-tViUnnbYAV00FLIhhi3v/dWt3Jxw4gZQcNoSCxCIFNJVCx7/D55/wXsrNIRANwdD" crossorigin="anonymous">
    <script>if (localStorage.getItem('sidebar-hidden') === '1') document.documentElement.classList.add('sidebar-hidden');
        // Recuerda desde qué grupo del menú se abrió una opción, para mostrarla en ese mismo grupo.
        document.addEventListener('click', e => { const g = e.target.closest('details.nav-group a')?.closest('details.nav-group')?.dataset.group; if (g) document.cookie = 'nav_group=' + g + ';path=/;SameSite=Lax'; });</script>
    <style>
        :root{
            --green: #006847;
            --green-700: #005b3e;
            --green-800: #004a33;
            --green-900: #033624;
            --yellow: #FFCD11;
            --surface: #ffffff;
            --surface-strong: #ffffff;
            --page-bg: #f3f5f4;
            --line: #e3e8e5;
            --line-strong: #cdd6d1;
            --grey-900: #1c2b24;
            --grey-700: #46574f;
            --grey-500: #6b7c74;
            --grey-100: #eef2f0;
            --grey-200: #dde5e1;
            --grey-300: #cfd9d4;
            --sidebar-w: 256px;
            --topbar-h: 56px;
            --footer-h: 0px;
            --radius: 10px;
            --ring: 0 0 0 3px rgba(0, 104, 71, .18);
            --shadow-card: 0 1px 2px rgba(16, 40, 30, .05), 0 1px 3px rgba(16, 40, 30, .04);
            --shadow-pop: 0 12px 32px rgba(16, 40, 30, .14);
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Manrope", "Segoe UI", system-ui, sans-serif;
            margin: 0;
            background: var(--page-bg);
            color: var(--grey-900);
            font-size: 15px;
            line-height: 1.5;
        }
        a { text-decoration: none; color: var(--green); }
        a:hover { color: var(--green-800); }

        /* ---------- Estructura: menú lateral + barra superior + contenido ---------- */
        .app-sidebar {
            position: fixed; inset: 0 auto 0 0; width: var(--sidebar-w); z-index: 1040;
            display: flex; flex-direction: column;
            background: var(--green-900); color: #d7ebe1;
            transition: transform .2s ease;
        }
        .sidebar-brand { display: flex; align-items: center; gap: 10px; padding: 14px 16px; min-height: var(--topbar-h); color: #fff; border-bottom: 1px solid rgba(255,255,255,.08); }
        .sidebar-brand:hover { color: #fff; }
        .sidebar-brand img { height: 38px; width: auto; }
        .sidebar-brand strong { display: block; font-size: .92rem; line-height: 1.15; font-weight: 800; }
        .sidebar-brand small { display: block; font-size: .7rem; color: #9fc4b3; line-height: 1.2; }
        .sidebar-search { padding: 12px 12px 6px; position: relative; }
        .sidebar-search i { position: absolute; left: 24px; top: 50%; transform: translateY(-25%); color: #8fb5a4; font-size: .85rem; pointer-events: none; }
        .sidebar-search input {
            width: 100%; padding: .5rem .7rem .5rem 2rem; border-radius: 8px; font-size: .86rem;
            background: rgba(255,255,255,.08); border: 1px solid rgba(255,255,255,.12); color: #fff; box-shadow: none;
        }
        .sidebar-search input::placeholder { color: #8fb5a4; }
        .sidebar-search input:focus { background: rgba(255,255,255,.14); border-color: rgba(255,205,17,.6); box-shadow: none; }
        .sidebar-search kbd { position: absolute; right: 20px; top: 50%; transform: translateY(-25%); background: rgba(255,255,255,.1); color: #9fc4b3; font-size: .68rem; padding: 1px 5px; border-radius: 4px; pointer-events: none; }
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 6px 8px 16px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,.18) transparent; }
        .nav-group { margin-bottom: 2px; }
        .nav-group > summary {
            list-style: none; cursor: pointer; display: flex; align-items: center; gap: 10px;
            padding: 8px 10px; border-radius: 8px; font-size: .88rem; font-weight: 700; color: #e6f3ec; user-select: none;
        }
        .nav-group > summary::-webkit-details-marker { display: none; }
        .nav-group > summary:hover { background: rgba(255,255,255,.07); }
        .nav-group > summary .bi:first-child { font-size: 1rem; width: 18px; text-align: center; color: #9fd1b9; }
        .nav-group > summary .chev { margin-left: auto; font-size: .7rem; transition: transform .15s ease; opacity: .7; }
        .nav-group[open] > summary .chev { transform: rotate(90deg); }
        .nav-group.current > summary { color: #fff; }
        .nav-group.current > summary .bi:first-child { color: var(--yellow); }
        .nav-group ul { list-style: none; margin: 2px 0 6px; padding: 0 0 0 18px; }
        .nav-group li a {
            display: flex; align-items: center; gap: 9px; padding: 6px 10px; border-radius: 7px;
            font-size: .85rem; font-weight: 500; color: #c3dccf; border-left: 2px solid rgba(255,255,255,.08);
            border-top-left-radius: 0; border-bottom-left-radius: 0;
        }
        .nav-group li a .bi { font-size: .9rem; opacity: .8; }
        .nav-badge { margin-left: auto; padding: 0 7px; border-radius: 999px; background: var(--yellow); color: #173629; font-size: .72rem; font-weight: 700; }
        .nav-group li a:hover { background: rgba(255,255,255,.07); color: #fff; }
        .nav-group li a.active { background: rgba(255,205,17,.14); color: #fff; font-weight: 700; border-left-color: var(--yellow); }
        .nav-group li a.active .bi { color: var(--yellow); opacity: 1; }
        .nav-empty { display: none; padding: 10px 12px; font-size: .82rem; color: #8fb5a4; }
        .sidebar-foot { padding: 10px 16px; border-top: 1px solid rgba(255,255,255,.08); font-size: .72rem; color: #86a99a; }

        .app-main { margin-left: var(--sidebar-w); min-height: 100vh; display: flex; flex-direction: column; transition: margin-left .2s ease; }
        .sidebar-hidden .app-sidebar { transform: translateX(-100%); }
        .sidebar-hidden .app-main { margin-left: 0; }
        .no-sidebar .app-main { margin-left: 0; }

        .app-topbar {
            position: sticky; top: 0; z-index: 1030; height: var(--topbar-h);
            display: flex; align-items: center; gap: 12px; padding: 0 20px;
            background: rgba(255,255,255,.94); backdrop-filter: blur(8px); border-bottom: 1px solid var(--line);
        }
        .topbar-btn {
            display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; flex: 0 0 auto;
            border-radius: 8px; border: 1px solid transparent; background: transparent; color: var(--grey-700); font-size: 1.15rem;
        }
        .topbar-btn:hover { background: var(--grey-100); color: var(--grey-900); }
        .crumbs { display: flex; align-items: center; gap: 6px; min-width: 0; font-size: .88rem; color: var(--grey-500); }
        .crumbs strong { color: var(--grey-900); font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .crumbs .bi-chevron-right { font-size: .7rem; }
        .topbar-right { margin-left: auto; display: flex; align-items: center; gap: 6px; }
        .user-menu-btn {
            display: inline-flex; align-items: center; gap: 9px; padding: 4px 8px 4px 4px; border-radius: 999px;
            border: 1px solid var(--line); background: #fff; color: var(--grey-900); font-size: .86rem; font-weight: 600;
        }
        .user-menu-btn:hover { background: var(--grey-100); }
        .user-menu-btn::after { display: none; }
        .avatar {
            width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center;
            background: var(--green); color: #fff; font-size: .78rem; font-weight: 800; letter-spacing: .02em;
        }
        .user-menu { min-width: 280px; padding: 6px; border-radius: 12px; border: 1px solid var(--line); box-shadow: var(--shadow-pop); }
        .user-menu .menu-head { padding: 8px 10px 10px; border-bottom: 1px solid var(--line); margin-bottom: 6px; }
        .user-menu .menu-head strong { display: block; font-size: .92rem; }
        .user-menu .menu-head small { display: block; color: var(--grey-500); }
        .user-menu .dropdown-item { display: flex; align-items: center; gap: 9px; border-radius: 8px; padding: .5rem .65rem; font-size: .88rem; color: var(--grey-900); }
        .user-menu .dropdown-item:hover { background: var(--grey-100); }
        .user-menu .dropdown-item.text-danger:hover { background: #fdecec; }
        .user-menu form { margin: 0; }
        .user-menu label { margin-bottom: 4px; }

        .sidebar-scrim { display: none; }
        @media (max-width: 991.98px){
            .app-sidebar { transform: translateX(-100%); box-shadow: var(--shadow-pop); }
            .app-main { margin-left: 0; }
            .sidebar-open .app-sidebar { transform: none; }
            .sidebar-open .sidebar-scrim { display: block; position: fixed; inset: 0; background: rgba(10,25,18,.45); z-index: 1035; }
            .app-topbar { padding: 0 12px; }
            .user-menu-btn .user-name, .sidebar-search kbd { display: none; }
        }

        .wrap { width: 100%; max-width: 1440px; margin: 0 auto; padding: 22px 24px 28px; flex: 1; }
        .no-sidebar .wrap { max-width: 1180px; }
        @media (max-width: 767.98px){ .wrap { padding: 16px 12px 24px; } }

        .app-footer { padding: 12px 24px; font-size: .78rem; color: var(--grey-500); border-top: 1px solid var(--line); display: flex; justify-content: space-between; gap: 8px 16px; flex-wrap: wrap; }
        .app-footer a { color: var(--grey-700); font-weight: 600; }

        /* ---------- Elementos base ---------- */
        /* Sin z-index: la lista va en <body> con su propio z-index; uno alto aquí tapaba el menú lateral en celular. */
        .searchable-wrapper { position: relative; overflow: visible; }
        .searchable-list { position: fixed; z-index: 3200; overflow-y: auto; overflow-x: hidden; }
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: var(--shadow-card);
        }
        h1, h2, h3, h4, h5 { color: var(--grey-900); letter-spacing: -.015em; }
        h2 { font-size: 1.35rem; font-weight: 800; }
        h3 { font-size: 1.08rem; font-weight: 700; }
        h4, h5 { font-weight: 700; }
        p { color: var(--grey-700); }
        .grid { display: grid; gap: 14px; }
        .grid-2 { grid-template-columns: repeat(2, minmax(0,1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0,1fr)); }
        label {
            display: block;
            font-size: .8rem;
            color: var(--grey-700);
            margin-bottom: 5px;
            font-weight: 700;
        }
        input, select, textarea {
            width: 100%;
            padding: .55rem .75rem;
            border: 1px solid var(--line-strong);
            border-radius: 8px;
            background: #ffffff;
            font-size: .92rem;
            color: var(--grey-900);
            min-height: 40px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        input::placeholder, textarea::placeholder { color: #8b9a93; }
        input[type="checkbox"], input[type="radio"] { width: auto; min-height: 0; accent-color: var(--green); transform: scale(1.1); transform-origin: left center; margin-right: 6px; }
        input[type="file"] { padding: .4rem .5rem; }
        input:focus, select:focus, textarea:focus { outline: none; box-shadow: var(--ring); border-color: var(--green); }
        input:disabled, select:disabled, textarea:disabled, input[readonly] { background: #f6f8f7; color: var(--grey-500); }
        select option { color: var(--grey-900); background: #ffffff; }
        textarea { min-height: 96px; }
        small { color: var(--grey-500); }

        .table-responsive {
            border-radius: 10px;
            border: 1px solid var(--line);
            overflow-x: auto;
            background: var(--surface-strong);
        }
        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th, td {
            text-align: left;
            padding: 10px 12px;
            border-bottom: 1px solid #edf1ef;
            font-size: .9rem;
            vertical-align: middle;
        }
        th {
            background: #f7f9f8;
            color: var(--grey-500);
            font-size: .74rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            font-weight: 700;
            white-space: nowrap;
        }
        .table-responsive thead th { position: sticky; top: 0; z-index: 1; }
        tbody tr:last-child > td { border-bottom: none; }
        tbody tr:hover { background: #f5faf7; }

        .btn-icon { padding: 6px 8px; min-height: auto; line-height: 1; }
        .btn {
            --bs-btn-font-weight: 700;
            --bs-btn-font-size: .88rem;
            --bs-btn-padding-x: .95rem;
            --bs-btn-padding-y: .5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            border-radius: 8px;
            min-height: 38px;
            white-space: nowrap;
            border-width: 1px;
            transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
        }
        .btn-sm { --bs-btn-padding-y: .3rem; --bs-btn-padding-x: .65rem; --bs-btn-font-size: .82rem; min-height: 32px; }
        .btn:focus-visible { box-shadow: var(--ring); }
        .btn-primary {
            --bs-btn-color: #fff;
            --bs-btn-bg: var(--green);
            --bs-btn-border-color: var(--green);
            --bs-btn-hover-color: #fff;
            --bs-btn-hover-bg: var(--green-700);
            --bs-btn-hover-border-color: var(--green-700);
            --bs-btn-active-color: #fff;
            --bs-btn-active-bg: var(--green-800);
            --bs-btn-active-border-color: var(--green-800);
            --bs-btn-disabled-bg: var(--green);
            --bs-btn-disabled-border-color: var(--green);
        }
        .btn-secondary,
        .btn-outline-secondary,
        .btn-light {
            --bs-btn-color: var(--grey-900);
            --bs-btn-bg: #fff;
            --bs-btn-border-color: var(--line-strong);
            --bs-btn-hover-color: var(--grey-900);
            --bs-btn-hover-bg: var(--grey-100);
            --bs-btn-hover-border-color: var(--line-strong);
            --bs-btn-active-color: var(--grey-900);
            --bs-btn-active-bg: var(--grey-200);
            --bs-btn-active-border-color: var(--line-strong);
            --bs-btn-disabled-color: var(--grey-500);
            --bs-btn-disabled-bg: #fff;
        }
        .btn-warning,
        .btn-support {
            --bs-btn-color: #1b1b18;
            --bs-btn-bg: var(--yellow);
            --bs-btn-border-color: #e9b800;
            --bs-btn-hover-color: #1b1b18;
            --bs-btn-hover-bg: #f2c000;
            --bs-btn-hover-border-color: #d9aa00;
            --bs-btn-active-bg: #e0b200;
        }
        .btn-outline-light {
            --bs-btn-color: #fff;
            --bs-btn-border-color: rgba(255,255,255,.4);
            --bs-btn-hover-bg: rgba(255,255,255,.12);
            --bs-btn-hover-border-color: rgba(255,255,255,.55);
        }
        .row { --bs-gutter-x: .9rem; --bs-gutter-y: .9rem; }

        .spinner { display:inline-block; width:15px; height:15px; border:2px solid rgba(255,255,255,.6); border-top-color:#fff; border-radius:50%; animation: spin 1s linear infinite; margin-right:6px; vertical-align: text-bottom; }
        .btn-secondary .spinner, .btn-outline-secondary .spinner, .btn-light .spinner, .btn-warning .spinner { border-color: rgba(0,0,0,.25); border-top-color: rgba(0,0,0,.65); }
        @keyframes spin { to { transform: rotate(360deg); } }

        .status,
        .error {
            display: flex; align-items: flex-start; gap: 10px;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 14px;
            font-weight: 600;
            font-size: .9rem;
        }
        .status::before, .error::before { font-family: "bootstrap-icons"; font-size: 1.05rem; line-height: 1.3; }
        .status { background:#ecf8f1; color:#0b5d3d; border:1px solid #bfe3cf; }
        .status::before { content: "\f26a"; }
        .error { background:#fef4ec; color:#9a3412; border:1px solid #fbd3b0; }
        .error::before { content: "\f33a"; }
        .error ul { margin: 4px 0 0; padding-left: 18px; font-weight: 500; }
        .flash-close { margin-left: auto; border: 0; background: transparent; color: inherit; opacity: .6; font-size: 1.1rem; line-height: 1; padding: 0 2px; }
        .flash-close:hover { opacity: 1; }
        .preview-banner { display:flex; justify-content:space-between; align-items:center; gap:8px 16px; flex-wrap:wrap; padding:10px 14px; border-radius:10px; margin-bottom:14px; background:#eaf1fe; border:1px solid #c7d8fb; color:#1d4ed8; font-weight:700; font-size:.9rem; }
        .preview-banner span { color:#475569; font-weight:500; }
        .actions-stick {
            position: sticky;
            bottom: 0;
            background: rgba(255,255,255,.97);
            border-top: 1px solid var(--line);
            padding-top: 12px;
            padding-bottom: 8px;
            z-index: 5;
        }
        /* Deja libre la esquina donde flotan los botones de ayuda (?) y chat. */
        @media (min-width: 768px){ .actions-stick { padding-right: 64px; } }

        .backdrop { position: fixed; inset:0; background: rgba(10,25,18,.45); display:none; align-items:center; justify-content:center; padding:12px; z-index: 2001; }
        .backdrop[aria-hidden="false"] { display:flex; }
        .backdrop .modal { display:block !important; position: relative; z-index: 2002; background:#fff; border-radius:12px; width:min(400px, 92vw); height:auto; max-height:none; border: 1px solid var(--line); box-shadow: var(--shadow-pop); box-sizing: border-box; }
        .backdrop .modal header { padding:14px 16px 0; position:relative; }
        .backdrop .modal header strong { font-size:1rem; }
        .modal .content { padding:10px 16px 14px; font-size:.92rem; color: var(--grey-700); }
        .modal .actions { display:flex; justify-content:flex-end; gap:6px; padding:0 16px 16px; }
        .close-x { position:absolute; right:12px; top:8px; background:transparent; border:none; color:var(--grey-500); font-size:22px; line-height:1; cursor:pointer; }

        .dataTables_wrapper .dataTables_length label,
        .dataTables_wrapper .dataTables_filter label { display: flex; align-items: center; gap: 6px; margin: 0; font-size: 14px; color: var(--grey-700); }
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input { height: 36px; min-height: 36px; padding: .3rem .6rem; font-size: .875rem; }
        .dataTables_wrapper .dataTables_filter input { width: 220px; }
        @media (max-width: 768px){
            .dataTables_wrapper .dataTables_filter input { width: 160px; }
            .dataTables_wrapper .dataTables_length select { width: 90px; }
        }
        .dataTables_wrapper .dataTables_info { font-size: 14px; color: var(--grey-700); padding-top: .25rem; }
        .dataTables_wrapper .dataTables_paginate { display:flex; gap:6px; align-items:center; padding-top:.25rem; flex-wrap: nowrap; }
        .dataTables_wrapper .dataTables_paginate .paginate_button { padding:.3rem .65rem !important; font-size:.85rem; line-height:1.2; border-radius:7px !important; border:1px solid var(--line-strong) !important; background:#fff !important; color: var(--grey-700) !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current { background: var(--green) !important; color:#fff !important; border-color: var(--green) !important; }
        .dataTables_wrapper .dataTables_paginate .paginate_button.disabled { opacity:.5; cursor: default !important; }
        .dataTables_wrapper { width: 100% !important; }

        /* Paginación de Laravel (Bootstrap) */
        .pagination { --bs-pagination-color: var(--grey-700); --bs-pagination-active-bg: var(--green); --bs-pagination-active-border-color: var(--green); --bs-pagination-focus-box-shadow: var(--ring); --bs-pagination-hover-color: var(--green-800); margin: 0; flex-wrap: wrap; }

        @media (max-width: 991.98px){
            .grid-3 { grid-template-columns: repeat(2, minmax(0,1fr)); }
        }
        @media (max-width: 767.98px){
            body { font-size: 14.5px; }
            .card { padding: 16px; }
            .grid-2, .grid-3 { grid-template-columns: minmax(0,1fr); }
            /* Un campo con "span 2" en una sola columna crearía otra y aplastaría el formulario. */
            .grid-2 > [style*="span"], .grid-3 > [style*="span"] { grid-column: 1 / -1 !important; }
            .actions-stick { position: static; border-top: 0; background: transparent; }
        }

        /* Piezas compartidas por las vistas de los módulos (encabezado, filtros, formularios, fichas) */
        .page-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px 16px; flex-wrap:wrap; }
        .page-head h2 { margin:0; }
        .page-head p { margin:4px 0 0; color: var(--grey-500); font-size: .9rem; }
        .page-head + * { margin-top:16px; }
        .page-actions, .btn-row { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
        .btn-row.end { justify-content:flex-end; }
        .field-pair { display:grid; grid-template-columns:minmax(0, 1fr) minmax(0, 1fr); gap:8px; }
        .filter-bar { display:flex; flex-wrap:wrap; gap:10px 12px; align-items:flex-end; margin:0 0 16px; padding:12px 14px; background:#f8faf9; border:1px solid var(--line); border-radius:10px; }
        .filter-bar > div { flex:1 1 170px; min-width:0; }
        .filter-bar > .filter-wide { flex:2 1 280px; }
        .filter-bar > .filter-actions { flex:0 0 auto; display:flex; gap:8px; flex-wrap:wrap; }
        .filter-bar label { margin-bottom:4px; font-size: .76rem; }
        .page-head + .filter-bar { margin-top:16px; }
        .form-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:14px 16px; }
        .form-grid > .wide { grid-column:1 / -1; }
        .form-grid > .span-2 { grid-column:span 2; }
        .form-section { border-top:1px solid var(--line); padding-top:18px; margin-top:18px; }
        .form-section:first-of-type { border-top:none; padding-top:0; margin-top:6px; }
        .form-section h3, .section-title { margin:0 0 12px; font-size:1rem; display:flex; align-items:center; gap:8px; }
        .form-section h3 i, .section-title i { color: var(--green); }
        .form-hint { display:block; margin-top:5px; color: var(--grey-500); font-size:.8rem; font-weight: 400; }
        .form-actions { display:flex; justify-content:flex-end; align-items:center; gap:10px; margin-top:20px; padding-top:16px; border-top:1px solid var(--line); flex-wrap:wrap; }
        .check-inline { display:flex; align-items:center; gap:8px; margin:0; min-height:40px; font-size:.92rem; font-weight:600; color: var(--grey-900); }
        .check-inline input { margin:0; }
        .form-grid > div:has(> .check-inline:only-child) { align-self:end; }
        .check-grid { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:8px; }
        .check-card { display:flex; align-items:center; gap:10px; margin:0; padding:10px 12px; border:1px solid var(--line-strong); border-radius:8px; background:#fff; font-size:.9rem; font-weight:600; color: var(--grey-900); cursor:pointer; }
        .check-card:has(input:checked) { border-color: var(--green); background: #f0f8f4; }
        .check-card input { margin:0; }
        .panel-soft { padding:14px 16px; border:1px solid var(--line); border-radius:10px; background:#f8faf9; }
        .text-soft { color: var(--grey-500); }
        .info-list { display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:12px 18px; margin:0; }
        .info-list > div { min-width:0; }
        .info-list dt { font-size:.75rem; color: var(--grey-500); font-weight:600; }
        .info-list dd { margin:2px 0 0; font-weight:600; color: var(--grey-900); overflow-wrap:anywhere; }
        .info-list dd.empty { color:#a3b0aa; font-weight:400; }
        .info-list .wide { grid-column:1 / -1; }
        .stat-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(170px, 1fr)); gap:12px; }
        .stat-tile { border:1px solid var(--line); border-radius:10px; padding:12px 14px; background:#fff; min-width:0; border-left: 3px solid var(--green); }
        .stat-tile small { display:block; font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; color: var(--grey-500); font-weight:700; }
        .stat-tile strong { display:block; margin-top:2px; font-size:1.25rem; color: var(--grey-900); overflow-wrap:anywhere; }
        .pill { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:999px; font-size:.78rem; font-weight:700; background:#eceff1; color:#374151; white-space:nowrap; }
        .pill-danger { background:#fde8e8; color:#b42318; }
        .pill-ok { background:#e3f5ea; color:#146c43; }
        .pill-warn { background:#fff4d1; color:#8a6100; }
        .pill-info { background:#e3edfd; color:#1d4ed8; }
        .split-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px 16px; flex-wrap:wrap; }
        .split-head > :first-child { flex:1 1 320px; min-width:0; }
        .table-actions { display:flex; gap:6px; justify-content:flex-end; align-items:center; flex-wrap:wrap; }
        .table-actions form { margin:0; }
        .empty-row { text-align:center; color: var(--grey-500); padding:28px 16px; }
        .pager { margin-top:14px; }
        .danger-zone summary { cursor:pointer; color: var(--grey-500); font-size:.88rem; }
        .danger-zone > div, .danger-zone > form { margin-top:12px; }
        @media (max-width: 991.98px) {
            .form-grid, .check-grid, .info-list { grid-template-columns:repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .form-grid, .check-grid, .info-list { grid-template-columns:minmax(0, 1fr); }
            .form-grid > .span-2 { grid-column:auto; }
            .stat-grid { grid-template-columns:repeat(2, minmax(0, 1fr)); gap:8px; }
            .stat-tile { padding:10px 12px; }
            .filter-bar > div, .filter-bar > .filter-wide { flex-basis:100%; }
            .form-actions .btn, .page-actions .btn { flex:1 1 auto; }
        }
        @media print {
            .app-sidebar, .app-topbar, .app-footer, .sidebar-scrim { display: none !important; }
            .app-main { margin-left: 0 !important; }
            body { background: #fff; }
        }
    </style>
    @stack('head')
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
@php($currentUser = auth()->user())
@php($originalUser = request()->attributes->get('original_user'))
@php($previewUser = request()->attributes->get('preview_user'))
@php($canUsePreviewMode = $originalUser instanceof \App\Models\User && $originalUser->role === 'superadmin')
@php($previewOptions = $canUsePreviewMode ? \App\Models\User::where('active', true)->orderBy('name')->get(['id', 'name', 'username']) : collect())
@php($navGroups = \App\Support\Navigation::for($currentUser))
@php($navCurrent = \App\Support\Navigation::current($navGroups, request()->cookie('nav_group')))
@php($displayName = $currentUser ? (trim($currentUser->name ?? '') !== '' ? $currentUser->name : $currentUser->username) : '')
@php($initials = collect(preg_split('/\s+/', trim($displayName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''))
@php($roleLabels = ['superadmin' => 'Superadministrador', 'admin' => 'Administrador', 'user' => 'Usuario'])
<body class="{{ $currentUser ? '' : 'no-sidebar' }}">
@if($currentUser)
    <aside class="app-sidebar" id="appSidebar" aria-label="Menú principal">
        <a class="sidebar-brand" href="{{ route('home') }}">
            <img src="@publicAsset('images/logo_marca.png')" alt="MARCA Shotcrete">
            <span>
                <strong>Administración Integral</strong>
                <small>Concreto Lanzado de Fresnillo</small>
            </span>
        </a>
        <div class="sidebar-search">
            <i class="bi bi-search"></i>
            <input type="search" id="navFilter" placeholder="Buscar en el menú" aria-label="Buscar en el menú" autocomplete="off">
            <kbd>Ctrl K</kbd>
        </div>
        <nav class="sidebar-nav" id="sidebarNav">
            @foreach($navGroups as $group)
                @php($isCurrentGroup = ($navCurrent['group']['key'] ?? null) === $group['key'])
                <details class="nav-group {{ $isCurrentGroup ? 'current' : '' }}" data-group="{{ $group['key'] }}" @if($isCurrentGroup || $group['key'] === 'inicio') open @endif>
                    <summary><i class="bi {{ $group['icon'] }}"></i><span>{{ $group['label'] }}</span><i class="bi bi-chevron-right chev"></i></summary>
                    <ul>
                        @foreach($group['items'] as $item)
                            <li>
                                <a href="{{ route($item['route']) }}" class="{{ $isCurrentGroup && ($navCurrent['item']['route'] ?? null) === $item['route'] ? 'active' : '' }}"
                                   @if($isCurrentGroup && ($navCurrent['item']['route'] ?? null) === $item['route']) aria-current="page" @endif>
                                    <i class="bi {{ $item['icon'] }}"></i><span>{{ $item['label'] }}</span>
                                    @if($item['badge'] ?? 0)<span class="nav-badge">{{ $item['badge'] }}<span class="visually-hidden"> con novedades</span></span>@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endforeach
            <div class="nav-empty" id="navEmpty">Sin coincidencias.</div>
        </nav>
        <div class="sidebar-foot">Concreto Lanzado de Fresnillo MARCA</div>
    </aside>
    <div class="sidebar-scrim" id="sidebarScrim"></div>
@endif

<div class="app-main">
    @if($currentUser)
        <header class="app-topbar">
            <button type="button" class="topbar-btn" id="sidebarToggle" aria-controls="appSidebar" aria-label="Mostrar u ocultar menú" title="Menú">
                <i class="bi bi-list"></i>
            </button>
            <div class="crumbs" aria-label="Ubicación">
                @if($navCurrent['group'])
                    <span class="d-none d-sm-inline">{{ $navCurrent['group']['label'] }}</span>
                    <i class="bi bi-chevron-right d-none d-sm-inline"></i>
                    <strong>{{ $navCurrent['item']['label'] }}</strong>
                @endif
            </div>
            <div class="topbar-right">
                <div class="dropdown">
                    <button type="button" class="user-menu-btn dropdown-toggle" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
                        <span class="avatar">{{ $initials ?: '?' }}</span>
                        <span class="user-name">{{ $previewUser?->name ?? $displayName }}</span>
                        <i class="bi bi-chevron-down" style="font-size:.7rem;"></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end user-menu">
                        <div class="menu-head">
                            <strong>{{ $displayName }}</strong>
                            <small>{{ $currentUser->username }} · {{ $roleLabels[$currentUser->role] ?? ucfirst((string) $currentUser->role) }}</small>
                        </div>
                        @if($canUsePreviewMode)
                            <form method="POST" action="{{ route('impersonation.start') }}" style="padding:.35rem .65rem .5rem;">
                                @csrf
                                <label for="previewUserSelect">Ver el sistema como</label>
                                <select id="previewUserSelect" name="preview_user_id">
                                    @foreach($previewOptions as $previewOption)
                                        <option value="{{ $previewOption->id }}" @selected((int) ($previewUser?->id ?? $originalUser->id) === (int) $previewOption->id)>
                                            {{ $previewOption->name }} - {{ $previewOption->username }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-secondary btn-sm w-100 mt-2">Cambiar vista</button>
                            </form>
                            @if($previewUser)
                                <form method="POST" action="{{ route('impersonation.stop') }}" style="padding:0 .65rem .5rem;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-primary btn-sm w-100">Volver a mi usuario</button>
                                </form>
                            @endif
                            <div class="dropdown-divider"></div>
                        @endif
                        <a class="dropdown-item" href="{{ route('password.change') }}"><i class="bi bi-key"></i>Cambiar contraseña</a>
                        <button type="button" class="dropdown-item" id="btnSupport"><i class="bi bi-life-preserver"></i>Soporte</button>
                        <div class="dropdown-divider"></div>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="dropdown-item text-danger" type="submit"><i class="bi bi-box-arrow-right"></i>Cerrar sesión</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
    @endif

    <main class="wrap">
        @if (session('status'))
            <div class="status" role="status"><span>{{ session('status') }}@if(session('printEntryId')) <a href="{{ route('warehouse.entries.print', session('printEntryId')) }}" target="_blank" style="font-weight:700; margin-left:8px;"><i class="bi bi-printer"></i> Imprimir entrada</a>@endif</span><button type="button" class="flash-close" aria-label="Cerrar" onclick="this.parentElement.remove()">&times;</button></div>
        @endif
        @if($previewUser instanceof \App\Models\User && $originalUser instanceof \App\Models\User)
            <div class="preview-banner">
                <div><i class="bi bi-eye me-1"></i>Vista activa como {{ $previewUser->name }} ({{ $previewUser->username }})</div>
                <span>Sesión original: {{ $originalUser->name }}</span>
            </div>
        @endif
        @includeWhen(auth()->check(), 'presheets.notice')
        @includeWhen(auth()->check(), 'users.invitations-notice')
        @if ($errors->any())
            <div class="error" role="alert">
                <div>
                    <strong>Revisa los errores:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <footer class="app-footer">
        <span>© {{ date('Y') }} Concreto Lanzado de Fresnillo MARCA · Av. Enrique Estrada #755, Las Américas, Fresnillo, Zac.</span>
        <span>Desarrollo: Manuel Hernández · @if(!$currentUser)<a href="#" id="btnSupport">Soporte</a>@else Sistemas @endif</span>
    </footer>

    <div class="backdrop" id="supportBackdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="supportTitle">
        <div class="modal" role="document">
            <header>
                <strong id="supportTitle">Soporte</strong>
                <button class="close-x" type="button" aria-label="Cerrar" id="btnCloseSupport">&times;</button>
            </header>
            <div class="content">
                Para soporte contacte al área de sistemas.
            </div>
            <div class="actions">
                <button class="btn btn-secondary" type="button" id="btnOkSupport">Entendido</button>
            </div>
        </div>
    </div>
</div>
@if(request()->routeIs('warehouse.*') || request()->routeIs('parts.*'))
    @include('warehouse.konami-game')
@endif
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
    (function(){
        const openBtn = document.getElementById('btnSupport');
        const closeBtn = document.getElementById('btnCloseSupport');
        const okBtn = document.getElementById('btnOkSupport');
        const backdrop = document.getElementById('supportBackdrop');
        function open(){ backdrop.setAttribute('aria-hidden','false'); }
        function close(){ backdrop.setAttribute('aria-hidden','true'); }
        if(openBtn) openBtn.addEventListener('click', function(e){ e.preventDefault(); open(); });
        if(closeBtn) closeBtn.addEventListener('click', close);
        if(okBtn) okBtn.addEventListener('click', close);
        if(backdrop) backdrop.addEventListener('click', function(e){ if(e.target === backdrop) close(); });
        document.addEventListener('keydown', function(e){ if(e.key === 'Escape') close(); });
    })();
    (function(){
        const root = document.documentElement;
        const toggle = document.getElementById('sidebarToggle');
        const scrim = document.getElementById('sidebarScrim');
        const mobile = () => window.innerWidth < 992;
        if (toggle) toggle.addEventListener('click', function(){
            if (mobile()) { root.classList.toggle('sidebar-open'); return; }
            const hidden = root.classList.toggle('sidebar-hidden');
            localStorage.setItem('sidebar-hidden', hidden ? '1' : '0');
        });
        if (scrim) scrim.addEventListener('click', () => root.classList.remove('sidebar-open'));

        // Buscador del menú: filtra opciones y abre los grupos con coincidencias. Ctrl+K lo enfoca.
        const filter = document.getElementById('navFilter');
        const nav = document.getElementById('sidebarNav');
        if (!filter || !nav) return;
        const norm = s => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
        const groups = Array.from(nav.querySelectorAll('.nav-group'));
        groups.forEach(g => g.dataset.wasOpen = g.open ? '1' : '');
        filter.addEventListener('input', function(){
            const q = norm(filter.value.trim());
            let any = false;
            groups.forEach(function(g){
                const groupHit = q && norm(g.querySelector('summary').textContent).includes(q);
                let hits = 0;
                g.querySelectorAll('li').forEach(function(li){
                    const show = !q || groupHit || norm(li.textContent).includes(q);
                    li.hidden = !show; if (show) hits++;
                });
                g.hidden = q && hits === 0;
                g.open = q ? hits > 0 : g.dataset.wasOpen === '1';
                if (hits) any = true;
            });
            document.getElementById('navEmpty').style.display = any ? 'none' : 'block';
        });
        filter.addEventListener('keydown', function(e){
            if (e.key === 'Enter') { const first = nav.querySelector('li:not([hidden]) a'); if (first) { e.preventDefault(); first.click(); } }
            if (e.key === 'Escape') { filter.value = ''; filter.dispatchEvent(new Event('input')); filter.blur(); }
        });
        document.addEventListener('keydown', function(e){
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (mobile()) root.classList.add('sidebar-open');
                root.classList.remove('sidebar-hidden');
                filter.focus(); filter.select();
            }
        });
        const active = nav.querySelector('a.active');
        if (active) active.scrollIntoView({ block: 'nearest' });
    })();
    // Deshabilitar boton de envio y mostrar spinner mientras se envia (para POST/PUT/PATCH/DELETE)
    (function(){
        let lastClickedSubmit = null;
        document.addEventListener('click', function(e){
            const btn = e.target.closest('button[type="submit"], input[type="submit"]');
            if(btn){ lastClickedSubmit = btn; }
        }, true);
        document.addEventListener('submit', function(e){
            const form = e.target;
            if(!(form instanceof HTMLFormElement)) return;
            const method = (form.getAttribute('method') || 'GET').toLowerCase();
            if(method === 'get') return; // no bloquear filtros GET
            const btn = lastClickedSubmit && form.contains(lastClickedSubmit)
                ? lastClickedSubmit
                : form.querySelector('button[type="submit"], input[type="submit"]');
            if(btn && !btn.dataset.loading){
                btn.dataset.loading = '1';
                btn.setAttribute('aria-busy','true');
                btn.disabled = true;
                // Mantener ancho aproximado usando contenido con spinner
                const isButton = btn.tagName === 'BUTTON';
                const original = btn.innerHTML;
                btn.dataset.original = original;
                const label = 'Cargando';
                if(isButton){
                    btn.innerHTML = '<span class="spinner"></span><span>'+label+'</span>';
                } else {
                    btn.value = label;
                }
            }
        }, true);
        // Si el envio es prevenido por JS, reactivar el boton
        document.addEventListener('submit', function(e){
            setTimeout(function(){
                if(e.defaultPrevented && lastClickedSubmit && lastClickedSubmit.dataset.loading){
                    lastClickedSubmit.disabled = false;
                    lastClickedSubmit.removeAttribute('aria-busy');
                    if(lastClickedSubmit.tagName === 'BUTTON' && lastClickedSubmit.dataset.original){
                        lastClickedSubmit.innerHTML = lastClickedSubmit.dataset.original;
                    }
                    delete lastClickedSubmit.dataset.loading;
                }
            });
        });
    })();
    // Modal de conflicto de sesion (cuenta en uso)
    (function(){
        const conflictMsg = @json(session('session_conflict'));
        if(!conflictMsg) return;
        // Crear modal on-the-fly reutilizando estilos existentes
        const backdrop = document.createElement('div');
        backdrop.className = 'backdrop';
        backdrop.setAttribute('aria-hidden','false');
        backdrop.setAttribute('role','dialog');
        backdrop.setAttribute('aria-modal','true');
        const modal = document.createElement('div');
        modal.className = 'modal';
        const header = document.createElement('header');
        header.innerHTML = '<strong>Sesi&oacute;n cerrada</strong>';
        const content = document.createElement('div');
        content.className = 'content';
        content.textContent = conflictMsg;
        const actions = document.createElement('div');
        actions.className = 'actions';
        const ok = document.createElement('button');
        ok.className = 'btn btn-secondary btn-sm';
        ok.textContent = 'Entendido';
        ok.addEventListener('click', ()=> document.body.removeChild(backdrop));
        actions.appendChild(ok);
        modal.appendChild(header); modal.appendChild(content); modal.appendChild(actions);
        backdrop.appendChild(modal);
        document.body.appendChild(backdrop);
    })();
</script>
@stack('scripts')
@auth
    @include('partials.help')
@endauth
@if(auth()->user()?->canUseChat())
    @include('chat.floating')
@endif
<script>
    // Las listas de los buscadores (.searchable-list) son position: fixed; al desplazar la página siguen a su buscador en vez de quedarse flotando.
    (function () {
        function follow() {
            var input = document.activeElement;
            if (!input || !input.classList || !input.classList.contains('searchable-input')) {
                return;
            }
            var rect = input.getBoundingClientRect();
            // Si el buscador quedó fuera de la pantalla o debajo de la barra superior, se cierra la lista.
            var visible = document.elementFromPoint(rect.left + 5, rect.top + rect.height / 2) === input;
            document.querySelectorAll('.searchable-list:not([hidden])').forEach(function (list) {
                if (!visible) {
                    list.hidden = true;
                    return;
                }
                list.style.left = rect.left + 'px';
                list.style.top = rect.bottom + 'px';
                list.style.width = rect.width + 'px';
            });
        }
        document.addEventListener('scroll', follow, true);
        window.addEventListener('resize', follow);
    })();
</script>
</body>
</html>
