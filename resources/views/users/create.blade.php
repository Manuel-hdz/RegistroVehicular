@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Nuevo usuario</h2>
            <p>Solo SuperAdmin. Los permisos por módulo se pueden ajustar después desde la lista de usuarios.</p>
        </div>
    </div>
    <form method="POST" action="{{ route('users.store') }}" id="userCreateForm">
        @csrf
        @include('users.partials.form', ['user' => null])

        <section class="form-section">
            <label class="check-card" style="max-width:360px;">
                <input type="checkbox" name="special_permissions" value="1" id="specialPermissionsToggle" @checked(old('special_permissions'))>
                <span>Permisos especiales</span>
            </label>
            <div id="specialPermissionsPanel" class="panel-soft" style="margin-top:12px; display:{{ old('special_permissions') ? 'block' : 'none' }};">
                <label>Acceso especial completo a otros módulos (administradores)</label>
                <div class="check-grid">
                    @foreach($moduleOptions as $moduleKey => $label)
                        <label class="check-card">
                            <input type="checkbox" name="module_permissions[]" value="{{ $moduleKey }}" @checked(in_array($moduleKey, old('module_permissions', []), true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <label style="margin:18px 0 12px;">Acciones por módulo (auxiliares o acceso parcial)</label>
                @include('users.partials.module-actions', ['modules' => $moduleCatalog, 'selected' => old('module_actions', [])])
            </div>
        </section>

        <div class="form-actions actions-stick">
            <a class="btn btn-secondary" href="{{ route('users.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var toggle = document.getElementById('specialPermissionsToggle');
        var panel = document.getElementById('specialPermissionsPanel');

        if (!toggle || !panel) {
            return;
        }

        function syncPanel() {
            panel.style.display = toggle.checked ? 'block' : 'none';
        }

        toggle.addEventListener('change', syncPanel);
        syncPanel();
    })();
</script>
@endpush
