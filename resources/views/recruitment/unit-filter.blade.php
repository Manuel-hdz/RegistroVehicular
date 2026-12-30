{{-- Filtro de unidad: solo si el usuario ve más de una. --}}
@if($units->count() > 1)
    <div>
        <label for="fUnit">Unidad</label>
        <select id="fUnit" name="unidad">
            <option value="">Todas</option>
            @foreach($units as $option)<option value="{{ $option->id }}" @selected(request()->integer('unidad') === $option->id)>{{ $option->name }}</option>@endforeach
        </select>
    </div>
@endif
