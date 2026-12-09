@once
    @push('head')
        <style>
            .at-head { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap; }
            .at-head h2 { margin:0; }
            .at-head p { margin:4px 0 0; color:#6b7280; }
            .at-tabs { display:flex; gap:6px; flex-wrap:wrap; }
            .at-filters { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:12px; align-items:end; margin-top:16px; }
            .at-filters label { margin-bottom:4px; }
            .at-stats { display:grid; grid-template-columns:repeat(auto-fit, minmax(120px, 1fr)); gap:10px; margin-top:16px; }
            .at-stat { border:1px solid #e5e7eb; border-radius:12px; padding:10px 12px; background:#fafafa; text-decoration:none; color:inherit; display:block; }
            .at-stat:hover, .at-stat.active { border-color:#15803d; background:#f0fdf4; }
            .at-stat small { display:block; font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:#6b7280; font-weight:700; }
            .at-stat strong { display:block; font-size:22px; color:#111827; margin-top:2px; }
            .at-badge { display:inline-block; border-radius:999px; padding:2px 10px; font-size:12px; font-weight:700; white-space:nowrap; }
            .at-asistencia { background:#e8f8ef; color:#166534; }
            .at-retardo { background:#fef3c7; color:#92400e; }
            .at-incompleta { background:#e0f2fe; color:#075985; }
            .at-falta { background:#feeff0; color:#b91c1c; }
            .at-justificada { background:#ede9fe; color:#5b21b6; }
            .at-descanso, .at-sin_checada { background:#f1f5f9; color:#475569; }
            .at-sin_turno { background:#ecfeff; color:#155e75; }
            .at-table td, .at-table th { vertical-align:middle; }
            .at-muted { color:#6b7280; font-size:13px; }
            .at-note { margin-top:12px; font-size:13px; color:#6b7280; }
        </style>
    @endpush
@endonce
