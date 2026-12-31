{{-- Periodicidad y reparto del neto. Recibe $prefix (ids) y $profile. --}}
<div><label for="{{ $prefix }}frequency">Periodicidad *</label><select id="{{ $prefix }}frequency" name="frequency">@foreach(\App\Models\PayrollProfile::FREQUENCIES as $key => $label)<option value="{{ $key }}" @selected($profile->frequency === $key)>{{ $label }}</option>@endforeach</select></div>
<div><label for="{{ $prefix }}mode">Cómo se paga el neto *</label><select id="{{ $prefix }}mode" name="payment_mode" data-pay-mode="{{ $prefix }}">@foreach(\App\Models\PayrollProfile::PAYMENT_MODES as $key => $label)<option value="{{ $key }}" @selected($profile->payment_mode === $key)>{{ $label }}</option>@endforeach</select></div>
<div data-pay-net hidden><label for="{{ $prefix }}net">Neto a pagar por periodo *</label><input type="number" id="{{ $prefix }}net" name="agreed_net" min="0.01" step="0.01" value="{{ $profile->agreed_net }}"><span class="form-hint">En un periodo sin incidencias, antes de INFONAVIT, FONACOT, pensión y préstamos.</span></div>
<div><label for="{{ $prefix }}value" id="{{ $prefix }}value_label">Cantidad o % por nómina</label><input type="number" id="{{ $prefix }}value" name="payment_value" min="0" step="0.01" value="{{ $profile->payment_value }}"></div>
<div data-pay-net hidden><label for="{{ $prefix }}cash">En efectivo (se completa solo)</label><output id="{{ $prefix }}cash" for="{{ $prefix }}net {{ $prefix }}value" style="display:block; padding:.5rem 0; font-weight:700;">—</output></div>
@once
@push('scripts')
<script>
    document.querySelectorAll('[data-pay-mode]').forEach(function (select) {
        var get = function (name) { return document.getElementById(select.dataset.payMode + name); };
        var value = get('value'), net = get('net'), cash = get('cash'), modes = @json(\App\Models\PayrollProfile::MODES_WITH_VALUE);
        function rest() {
            var left = Math.round((Number(net.value) - Number(value.value)) * 100) / 100, over = select.value === 'neto' && net.value !== '' && left < 0;
            cash.textContent = net.value === '' || over ? '—' : left.toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });
            value.setCustomValidity(over ? 'Lo que va al banco no puede ser más que el neto a pagar.' : '');
        }
        function sync() {
            var on = modes.indexOf(select.value) !== -1, agreed = select.value === 'neto';
            value.disabled = !on; value.required = on;
            net.disabled = !agreed; net.required = agreed;
            net.closest('[data-pay-net]').hidden = cash.closest('[data-pay-net]').hidden = !agreed;
            get('value_label').textContent = agreed ? 'Al banco *' : 'Cantidad o % por nómina';
            rest();
        }
        select.addEventListener('change', sync); value.addEventListener('input', rest); net.addEventListener('input', rest); sync();
    });
</script>
@endpush
@endonce
