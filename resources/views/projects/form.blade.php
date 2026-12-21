<div class="form-grid">
    <div style="grid-column:1 / -1;"><label for="project_name">Nombre *</label><input id="project_name" name="name" maxlength="120" value="{{ old('status') ? old('name') : $project->name }}" required></div>
    <div style="grid-column:1 / -1;"><label for="description">Descripción</label><textarea id="description" name="description" rows="2" maxlength="2000">{{ old('description', $project->description) }}</textarea></div>
    <div><label for="responsible">Responsable</label><input id="responsible" name="responsible" maxlength="120" value="{{ old('responsible', $project->responsible) }}"></div>
    <div><label for="unit">Qué se cuenta</label><input id="unit" name="unit" maxlength="30" value="{{ old('unit', $project->unit) }}" placeholder="procesos, equipos, tareas…"></div>
    <div>
        <label for="status">Estado *</label>
        <select id="status" name="status" required>
            @foreach(\App\Models\Project::STATUSES as $o)<option @selected(old('status', $project->status) === $o)>{{ $o }}</option>@endforeach
        </select>
    </div>
    <div><label for="due_on">Fecha compromiso</label><input type="date" id="due_on" name="due_on" value="{{ old('due_on', $project->due_on?->toDateString()) }}"></div>
</div>
