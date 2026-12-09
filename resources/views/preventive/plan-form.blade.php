@extends('layouts.app')

@section('content')
@php($tasks = old('tasks', $plan->tasks->map(fn ($t) => $t->only(['system', 'application', 'description']))->all() ?: [['description' => '']]))
<div class="card">
    <div class="page-head">
        <div>
            <h2>{{ $plan->exists ? 'Editar gama '.$plan->code : 'Nueva gama' }}</h2>
            <p>La familia debe escribirse igual que en los equipos (por ejemplo TROMPO, SCOOP, CLF).</p>
        </div>
    </div>
    <form method="POST" action="{{ $plan->exists ? route('maintenance-plans.update', $plan) : route('maintenance-plans.store') }}">
        @csrf
        @if($plan->exists) @method('PUT') @endif
        <section class="form-section">
            <div class="form-grid">
                <div><label>Clave *</label><input name="code" value="{{ old('code', $plan->code) }}" maxlength="20" required></div>
                <div class="span-2"><label>Nombre *</label><input name="name" value="{{ old('name', $plan->name) }}" maxlength="150" required></div>
                <div><label>Familia *</label><input name="family" value="{{ old('family', $plan->family) }}" maxlength="120" required></div>
                <div><label>Área</label><input name="area" value="{{ old('area', $plan->area) }}" maxlength="60" placeholder="Vacío = todas"></div>
                <div><label>A las (horas o km) *</label><input type="number" name="step" value="{{ old('step', $plan->step) }}" min="1" required></div>
                <div class="span-2"><label>Descripción</label><input name="description" value="{{ old('description', $plan->description) }}" maxlength="2000"></div>
                <div>
                    <input type="hidden" name="active" value="0">
                    <label class="check-inline"><input type="checkbox" name="active" value="1" @checked(old('active', $plan->active))> Activa</label>
                </div>
            </div>
        </section>
        <section class="form-section">
            <h3><i class="bi bi-list-check"></i> Tareas</h3>
            @error('tasks')<div class="text-danger">{{ $message }}</div>@enderror
            <div class="table-responsive">
                <table class="table table-sm align-middle" style="width:100%;" id="tasksTable">
                    <thead><tr><th style="width:20%;">Sistema</th><th style="width:20%;">Aplicación</th><th>Tarea *</th><th></th></tr></thead>
                    <tbody>
                        @foreach($tasks as $i => $task)
                            <tr>
                                <td><input name="tasks[{{ $i }}][system]" value="{{ $task['system'] ?? '' }}" maxlength="120" aria-label="Sistema"></td>
                                <td><input name="tasks[{{ $i }}][application]" value="{{ $task['application'] ?? '' }}" maxlength="120" aria-label="Aplicación"></td>
                                <td><textarea name="tasks[{{ $i }}][description]" rows="2" maxlength="2000" aria-label="Tarea">{{ $task['description'] ?? '' }}</textarea></td>
                                <td><button type="button" class="btn btn-sm btn-link text-danger p-0" data-remove-row title="Quitar" aria-label="Quitar"><i class="bi bi-x-lg"></i></button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary" data-add-row="tasksTable"><i class="bi bi-plus-lg"></i> Agregar tarea</button>
        </section>
        <div class="form-actions">
            <a class="btn btn-secondary" href="{{ route('maintenance-plans.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit"><i class="bi bi-check-lg"></i> Guardar</button>
        </div>
    </form>
    @if($plan->exists)
        <details class="danger-zone" style="margin-top:16px;">
            <summary>Eliminar gama</summary>
            <p class="text-soft">Los servicios ya registrados con esta gama se conservan, pero sin gama.</p>
            <form method="POST" action="{{ route('maintenance-plans.destroy', $plan) }}" onsubmit="return confirm('¿Eliminar la gama {{ $plan->code }}?');">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit"><i class="bi bi-trash"></i> Eliminar</button>
            </form>
        </details>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        document.querySelector('[data-add-row]').addEventListener('click', () => {
            const body = document.querySelector('#tasksTable tbody');
            const row = body.lastElementChild.cloneNode(true);
            const index = body.children.length;
            row.querySelectorAll('[name]').forEach(field => { field.name = field.name.replace(/\[\d+\]/, '[' + index + ']'); field.value = ''; });
            body.appendChild(row);
        });
        document.addEventListener('click', event => {
            const button = event.target.closest('[data-remove-row]');
            if (! button) return;
            const body = button.closest('tbody');
            if (body.children.length > 1) button.closest('tr').remove();
            else button.closest('tr').querySelectorAll('input, textarea').forEach(field => { field.value = ''; });
        });
    })();
</script>
@endpush
