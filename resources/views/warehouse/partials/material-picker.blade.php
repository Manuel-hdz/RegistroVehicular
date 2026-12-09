{{-- Selector de materiales con existencia: se escanea el código de barras o se teclea la clave/nombre. --}}
@php($oldLines = collect(old('materials', []))->values())
<div class="material-picker" data-materials='@json($materials)' data-old='@json($oldLines)'>
    <label for="pickerScan">Clave, código de barras o nombre</label>
    <div style="display:grid; grid-template-columns:minmax(0,1fr) auto; gap:8px;">
        <input id="pickerScan" type="text" autocomplete="off" list="pickerOptions" placeholder="Escanea o escribe y presiona Enter">
        <button type="button" class="btn btn-secondary" id="pickerAdd"><i class="bi bi-plus-lg"></i> Agregar</button>
    </div>
    <datalist id="pickerOptions">
        @foreach($materials as $material)
            <option value="{{ $material['clave'] }}">{{ $material['name'] }}{{ $material['characteristics'] ? ' ('.$material['characteristics'].')' : '' }} · existencia {{ rtrim(rtrim(number_format($material['stock'], 2), '0'), '.') }}</option>
        @endforeach
    </datalist>
    <div id="pickerMessage" class="warehouse-history-meta" style="margin-top:6px;">Cada lectura del mismo material suma uno a la cantidad.</div>

    <div class="table-responsive" style="margin-top:12px;">
        <table class="table align-middle" style="width:100%;">
            <thead>
                <tr>
                    <th>Clave</th>
                    <th>Material</th>
                    <th style="text-align:right;">Existencia</th>
                    <th style="width:140px;">Cantidad</th>
                    <th style="width:48px;"></th>
                </tr>
            </thead>
            <tbody id="pickerRows">
                <tr id="pickerEmpty"><td colspan="5" style="color:#6b7280;">Aún no hay materiales en la lista.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var root = document.querySelector('.material-picker');
    var materials = JSON.parse(root.dataset.materials);
    var oldLines = JSON.parse(root.dataset.old);
    var scan = document.getElementById('pickerScan');
    var rows = document.getElementById('pickerRows');
    var empty = document.getElementById('pickerEmpty');
    var message = document.getElementById('pickerMessage');
    var index = 0;

    function find(term) {
        term = term.trim().toUpperCase();
        if (!term) return null;
        var exact = materials.find(function (m) { return m.codes.indexOf(term) !== -1; });
        if (exact) return exact;
        var byName = materials.filter(function (m) { return m.name.toUpperCase().indexOf(term) !== -1; });
        return byName.length === 1 ? byName[0] : (byName.length > 1 ? byName : null);
    }

    function format(n) { return Number(n).toLocaleString('es-MX', { maximumFractionDigits: 2 }); }

    function add(material, quantity) {
        var existing = rows.querySelector('tr[data-part="' + material.id + '"]');
        if (existing) {
            var input = existing.querySelector('input[type=number]');
            input.value = Math.round((Number(input.value || 0) + quantity) * 100) / 100;
            check(existing);
            return;
        }
        empty.style.display = 'none';
        var tr = document.createElement('tr');
        tr.dataset.part = material.id;
        tr.dataset.stock = material.stock;
        tr.innerHTML = '<td><strong></strong></td><td></td><td style="text-align:right;"></td>'
            + '<td><input type="number" step="0.01" min="0.01" required name="materials[' + index + '][quantity]">'
            + '<input type="hidden" name="materials[' + index + '][part_id]"></td>'
            + '<td><button type="button" class="btn btn-sm btn-outline-danger" title="Quitar"><i class="bi bi-x-lg"></i></button></td>';
        tr.children[0].firstChild.textContent = material.clave || '';
        tr.children[1].textContent = material.name + (material.characteristics ? ' (' + material.characteristics + ')' : '') + (material.unit ? ' · ' + material.unit : '');
        tr.children[2].textContent = format(material.stock);
        tr.querySelector('input[type=hidden]').value = material.id;
        var qty = tr.querySelector('input[type=number]');
        qty.value = quantity;
        qty.addEventListener('input', function () { check(tr); });
        tr.querySelector('button').addEventListener('click', function () {
            tr.remove();
            if (!rows.querySelector('tr[data-part]')) empty.style.display = '';
        });
        rows.appendChild(tr);
        index++;
        check(tr);
    }

    function check(tr) {
        var input = tr.querySelector('input[type=number]');
        var over = Number(input.value) > Number(tr.dataset.stock);
        input.style.borderColor = over ? '#dc2626' : '';
        input.title = over ? 'Más que la existencia' : '';
    }

    function submitScan() {
        var result = find(scan.value);
        if (!result) {
            message.textContent = 'No hay existencia de "' + scan.value + '" en este almacén.';
            message.style.color = '#b91c1c';
        } else if (Array.isArray(result)) {
            message.textContent = 'Hay ' + result.length + ' materiales con ese nombre; elige uno de la lista o usa la clave.';
            message.style.color = '#b45309';
            return;
        } else {
            add(result, 1);
            message.textContent = 'Agregado: ' + result.name;
            message.style.color = '';
        }
        scan.value = '';
        scan.focus();
    }

    scan.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); submitScan(); }
    });
    document.getElementById('pickerAdd').addEventListener('click', submitScan);

    oldLines.forEach(function (line) {
        var material = materials.find(function (m) { return String(m.id) === String(line.part_id); });
        if (material) add(material, Number(line.quantity) || 1);
    });
    scan.focus();
})();
</script>
