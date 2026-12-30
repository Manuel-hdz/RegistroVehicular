{{-- Periodicidad y reparto del neto. Recibe $prefix (ids) y $profile. --}}
<div><label for="{{ $prefix }}frequency">Periodicidad *</label><select id="{{ $prefix }}frequency" name="frequency">@foreach(\App\Models\PayrollProfile::FREQUENCIES as $key => $label)<option value="{{ $key }}" @selected($profile->frequency === $key)>{{ $label }}</option>@endforeach</select></div>
<div><label for="{{ $prefix }}mode">Cómo se paga el neto *</label><select id="{{ $prefix }}mode" name="payment_mode" data-pay-mode="{{ $prefix }}value">@foreach(\App\Models\PayrollProfile::PAYMENT_MODES as $key => $label)<option value="{{ $key }}" @selected($profile->payment_mode === $key)>{{ $label }}</option>@endforeach</select></div>
<div><label for="{{ $prefix }}value">Cantidad o % por nómina</label><input type="number" id="{{ $prefix }}value" name="payment_value" min="0.01" step="0.01" value="{{ $profile->payment_value }}"></div>
@once
@push('scripts')
<script>
    document.querySelectorAll('[data-pay-mode]').forEach(function (select) {
        var input = document.getElementById(select.dataset.payMode), modes = @json(\App\Models\PayrollProfile::MODES_WITH_VALUE);
        function sync() { var on = modes.indexOf(select.value) !== -1; input.disabled = !on; input.required = on; }
        select.addEventListener('change', sync); sync();
    });
</script>
@endpush
@endonce
