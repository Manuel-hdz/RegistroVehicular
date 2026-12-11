@foreach(\App\Models\FailureCode::KINDS as $kind => $label)
    @php($field = \App\Models\FailureCode::FIELDS[$kind])
    <div>
        <label for="{{ $field }}">{{ $label }} *</label>
        <select id="{{ $field }}" name="{{ $field }}" required>
            <option value="">Seleccione…</option>
            @foreach($failureCodes->get($kind, []) as $code)<option value="{{ $code->id }}" @selected((string) old($field, $repair->{$field}) === (string) $code->id)>{{ $code->name }}</option>@endforeach
        </select>
    </div>
@endforeach
