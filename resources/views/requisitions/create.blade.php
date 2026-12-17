@extends('layouts.app')

@php
    $oldItems = old('items', [
        ['material_name' => '', 'quantity' => 1, 'unit' => 'PZA', 'application' => '', 'equipment_vehicle_id' => '', 'justification' => ''],
    ]);
@endphp

@section('content')
<div class="card" style="background:linear-gradient(135deg, #f5fff9, #ffffff 55%, #eefbf4); border-color:#cfe8d8;">
    <div class="page-head">
        <div>
            <h2>Solicitud de materiales y refacciones</h2>
            <p>
                Departamento: <strong>{{ $departmentLabel }}</strong>.
                @if($needsAuthorization)
                    Tu requisición llegará a Compras cuando la autorice el administrador de tu departamento.
                @else
                    Tu requisición se enviará directo a Compras.
                @endif
            </p>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('requisitions.store') }}" class="grid" id="requisitionForm">
    @csrf
    <div class="card">
        <h3 style="margin-top:0">Datos principales</h3>
        <div class="grid grid-3">
            <div>
                <label for="requester_name">Solicitante</label>
                <input id="requester_name" name="requester_name" value="{{ old('requester_name', auth()->user()->name) }}" required maxlength="150">
            </div>
            <div>
                <label for="priority">Prioridad</label>
                <select id="priority" name="priority" required>
                    @foreach(\App\Models\Requisition::PRIORITIES as $key => $label)
                        <option value="{{ $key }}" @selected(old('priority', 'media') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="grid-column: span 1;">
                <label for="cost_center_id">Centro de costos</label>
                <select id="cost_center_id" name="cost_center_id" required {{ $costCenters->isEmpty() ? 'disabled' : '' }}>
                    <option value="">Selecciona un centro</option>
                    @foreach($costCenters as $costCenter)
                        <option value="{{ $costCenter->id }}" @selected(old('cost_center_id') == $costCenter->id)>
                            {{ $costCenter->code }} - {{ $costCenter->name }}
                        </option>
                    @endforeach
                </select>
                @if($costCenters->isEmpty())
                    <small style="color:#b45309;">No hay centros de costos activos. Pide a administración que registre uno.</small>
                @endif
            </div>
            <div style="grid-column: 1 / -1;">
                <label for="justification">Justificación técnica</label>
                <textarea id="justification" name="justification" maxlength="1000" required placeholder="Para qué se necesita el material">{{ old('justification') }}</textarea>
            </div>
            <div style="grid-column: 1 / -1;">
                <label for="observations">Observaciones (opcional)</label>
                <textarea id="observations" name="observations" maxlength="1000">{{ old('observations') }}</textarea>
            </div>
        </div>
    </div>

    <div class="card">
        <div style="margin-bottom:14px;">
            <h3 style="margin:0;">Material solicitado</h3>
            <p style="margin:4px 0 0; color:#6b7280;">Agrega cada material o refaccion por separado.</p>
        </div>

        <div id="partFinder" data-url="{{ route('requisitions.parts') }}" style="border:1px solid #d7e8de; border-radius:10px; padding:12px; margin-bottom:16px; background:#f8fbf9;">
            <label for="partFinderInput"><i class="bi bi-search"></i> Buscar pieza en el catálogo</label>
            <input id="partFinderInput" type="search" autocomplete="off" placeholder="Nombre, número de parte, clave, marca o modelo de equipo">
            <div class="btn-row" style="margin-top:8px; gap:6px; flex-wrap:wrap;">
                <small style="color:#6b7280; align-self:center;">Buscar en internet:</small>
                <span id="partFinderWeb" style="display:flex; gap:6px; flex-wrap:wrap;"></span>
            </div>
            <div id="partFinderResults" style="display:grid; gap:8px; margin-top:10px;"></div>
        </div>

        <datalist id="partSuggestions">
            @foreach($partSuggestions as $partName)
                <option value="{{ $partName }}"></option>
            @endforeach
        </datalist>

        <div id="requisitionItems" class="grid" style="gap:16px;">
            @foreach($oldItems as $index => $item)
                <div class="card requisition-item" data-index="{{ $index }}" style="margin-bottom:0; border-color:#d7e8de; background:#fbfffc;">
                    <div style="margin-bottom:10px;">
                        <strong>Registro {{ $loop->iteration }}</strong>
                    </div>
                    <div class="grid grid-2">
                        <div>
                            <label>Material o refaccion</label>
                            <input name="items[{{ $index }}][material_name]" value="{{ $item['material_name'] ?? '' }}" list="partSuggestions" required>
                        </div>
                        <div>
                            <label>Cantidad</label>
                            <input type="number" step="0.01" min="0.01" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" required>
                        </div>
                        <div>
                            <label>Unidad</label>
                            <input name="items[{{ $index }}][unit]" value="{{ $item['unit'] ?? 'PZA' }}" maxlength="20" required>
                        </div>
                        <div>
                            <label>Aplicación</label>
                            <input name="items[{{ $index }}][application]" value="{{ $item['application'] ?? '' }}" maxlength="150" placeholder="Dónde o en qué se usará">
                        </div>
                        <div>
                            <label>Equipo destino</label>
                            <select name="items[{{ $index }}][equipment_vehicle_id]">
                                <option value="">Sin equipo especifico</option>
                                @foreach($vehicles as $vehicle)
                                    <option value="{{ $vehicle->id }}" @selected(($item['equipment_vehicle_id'] ?? '') == $vehicle->id)>
                                        {{ $vehicle->identifier ?: 'Unidad '.$vehicle->id }}{{ $vehicle->plate ? ' / '.$vehicle->plate : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label>Justificacion</label>
                            <textarea name="items[{{ $index }}][justification]" maxlength="255" placeholder="Explica brevemente por que se solicita">{{ $item['justification'] ?? '' }}</textarea>
                        </div>
                    </div>
                    <div class="btn-row end" style="margin-top:14px;">
                        <button
                            type="button"
                            class="btn btn-danger btn-remove-item"
                            style="width:auto; margin-left:auto; color:#ffffff;{{ count($oldItems) === 1 ? ' display:none;' : '' }}"
                        >
                            <i class="bi bi-trash"></i>Desechar registro
                        </button>
                    </div>
                </div>
                @if($loop->first)
                    <div class="btn-row" id="addItemRow">
                        <button type="button" class="btn btn-secondary" id="addItemButton">
                            <i class="bi bi-plus-circle me-1"></i>Agregar material
                        </button>
                    </div>
                @endif
            @endforeach
        </div>

        <template id="requisitionItemTemplate">
            <div class="card requisition-item" data-index="__INDEX__" style="margin-bottom:0; border-color:#d7e8de; background:#fbfffc;">
                <div style="margin-bottom:10px;">
                    <strong>Registro __NUMBER__</strong>
                </div>
                <div class="grid grid-2">
                    <div>
                        <label>Material o refaccion</label>
                        <input name="items[__INDEX__][material_name]" value="" list="partSuggestions" required>
                    </div>
                    <div>
                        <label>Cantidad</label>
                        <input type="number" step="0.01" min="0.01" name="items[__INDEX__][quantity]" value="1" required>
                    </div>
                    <div>
                        <label>Unidad</label>
                        <input name="items[__INDEX__][unit]" value="PZA" maxlength="20" required>
                    </div>
                    <div>
                        <label>Aplicación</label>
                        <input name="items[__INDEX__][application]" value="" maxlength="150" placeholder="Dónde o en qué se usará">
                    </div>
                    <div>
                        <label>Equipo destino</label>
                        <select name="items[__INDEX__][equipment_vehicle_id]">
                            <option value="">Sin equipo especifico</option>
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">
                                    {{ $vehicle->identifier ?: 'Unidad '.$vehicle->id }}{{ $vehicle->plate ? ' / '.$vehicle->plate : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label>Justificacion</label>
                        <textarea name="items[__INDEX__][justification]" maxlength="255" placeholder="Explica brevemente por que se solicita"></textarea>
                    </div>
                </div>
                <div class="btn-row end" style="margin-top:14px;">
                    <button type="button" class="btn btn-danger btn-remove-item" style="width:auto; margin-left:auto; color:#ffffff;">
                        <i class="bi bi-trash"></i>Desechar registro
                    </button>
                </div>
            </div>
        </template>
    </div>

    <div class="card actions-stick">
        <div class="btn-row" style="justify-content:space-between;">
            <small style="color:#4b5563;">{{ $needsAuthorization ? 'Quedará por autorizar.' : 'Se enviará a Compras.' }}</small>
            <button type="submit" class="btn btn-primary" {{ $costCenters->isEmpty() ? 'disabled' : '' }}>Guardar solicitud</button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
    <script>
        (function () {
            var list = document.getElementById('requisitionItems');
            var template = document.getElementById('requisitionItemTemplate');
            var addButton = document.getElementById('addItemButton');
            var addButtonRow = document.getElementById('addItemRow');

            if (!list || !template || !addButton || !addButtonRow) {
                return;
            }

            function refreshRows() {
                var items = list.querySelectorAll('.requisition-item');

                items.forEach(function (item, index) {
                    var title = item.querySelector('strong');
                    var removeButton = item.querySelector('.btn-remove-item');

                    item.dataset.index = index;
                    if (title) {
                        title.textContent = 'Registro ' + (index + 1);
                    }

                    item.querySelectorAll('input, select, textarea').forEach(function (field) {
                        if (!field.name) {
                            return;
                        }

                        field.name = field.name.replace(/items\[\d+\]/, 'items[' + index + ']');
                    });

                    if (removeButton) {
                        removeButton.style.display = items.length === 1 ? 'none' : '';
                    }
                });

                if (items.length > 0) {
                    items[0].insertAdjacentElement('afterend', addButtonRow);
                }
            }

            addButton.addEventListener('click', function () {
                var index = list.querySelectorAll('.requisition-item').length;
                var html = template.innerHTML
                    .replaceAll('__INDEX__', index)
                    .replaceAll('__NUMBER__', index + 1);
                list.insertAdjacentHTML('beforeend', html);
                refreshRows();
            });

            list.addEventListener('click', function (event) {
                var removeButton = event.target.closest('.btn-remove-item');
                if (!removeButton) {
                    return;
                }

                var item = removeButton.closest('.requisition-item');
                if (!item) {
                    return;
                }

                item.remove();
                refreshRows();
            });

            refreshRows();

            // Buscador del catálogo y búsqueda en internet del número de parte.
            var finder = document.getElementById('partFinder');
            var input = document.getElementById('partFinderInput');
            var results = document.getElementById('partFinderResults');
            var web = document.getElementById('partFinderWeb');
            var sites = [
                ['Google', function (q) { return 'https://www.google.com/search?q=' + encodeURIComponent(q); }],
                ['Imágenes', function (q) { return 'https://www.google.com/search?tbm=isch&q=' + encodeURIComponent(q); }],
                ['Mercado Libre', function (q) { return 'https://listado.mercadolibre.com.mx/' + encodeURIComponent(q.trim().replace(/\s+/g, '-')); }],
                ['Amazon', function (q) { return 'https://www.amazon.com.mx/s?k=' + encodeURIComponent(q); }]
            ];
            var timer = null;
            var request = 0;

            function el(tag, text, style) {
                var node = document.createElement(tag);
                if (text) { node.textContent = text; }
                if (style) { node.style.cssText = style; }
                return node;
            }

            function webLinks(query) {
                var box = el('span', '', 'display:flex; gap:6px; flex-wrap:wrap;');
                sites.forEach(function (site) {
                    var link = el('a', site[0]);
                    link.href = site[1](query);
                    link.target = '_blank';
                    link.rel = 'noopener';
                    link.className = 'btn btn-secondary';
                    link.style.cssText = 'width:auto; padding:3px 10px; font-size:.8rem;';
                    box.appendChild(link);
                });
                return box;
            }

            function useMaterial(part) {
                var rows = list.querySelectorAll('.requisition-item');
                var row = Array.prototype.find.call(rows, function (item) {
                    return item.querySelector('input[name$="[material_name]"]').value.trim() === '';
                });
                if (!row) {
                    addButton.click();
                    rows = list.querySelectorAll('.requisition-item');
                    row = rows[rows.length - 1];
                }
                var name = part.name + (part.part_number ? ' (No. parte ' + part.part_number + (part.brand ? ' ' + part.brand : '') + ')' : '');
                row.querySelector('input[name$="[material_name]"]').value = name.slice(0, 180);
                if (part.unit) { row.querySelector('input[name$="[unit]"]').value = part.unit; }
                row.querySelector('input[name$="[quantity]"]').focus();
                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            function render(parts, query) {
                results.innerHTML = '';
                if (!parts.length) {
                    results.appendChild(el('small', 'No está en el catálogo. Puedes escribirlo a mano en el registro y buscarlo en internet con los botones de arriba.', 'color:#6b7280;'));
                    return;
                }
                parts.forEach(function (part) {
                    var card = el('div', '', 'display:flex; gap:10px; align-items:flex-start; border:1px solid #e5e7eb; border-radius:8px; padding:8px; background:#fff;');
                    if (part.photo) {
                        var img = el('img', '', 'width:56px; height:56px; object-fit:cover; border-radius:6px; flex:0 0 auto;');
                        img.src = part.photo;
                        img.alt = '';
                        card.appendChild(img);
                    }
                    var info = el('div', '', 'flex:1 1 auto; min-width:0;');
                    info.appendChild(el('strong', part.name));
                    var codes = [part.clave ? 'Clave ' + part.clave : '', part.brand || '', part.part_number ? 'No. parte ' + part.part_number : '',
                        part.equivalences.length ? 'Equivale a ' + part.equivalences.join(', ') : ''].filter(Boolean).join(' · ');
                    if (codes) { info.appendChild(el('div', codes, 'font-size:.85rem; color:#374151;')); }
                    var uses = [part.compatible_models ? 'Para ' + part.compatible_models : '', part.application || '', part.characteristics || ''].filter(Boolean).join(' · ');
                    if (uses) { info.appendChild(el('div', uses, 'font-size:.8rem; color:#6b7280;')); }
                    var stock = 'Existencia en almacén: ' + part.stock + ' ' + (part.unit || '');
                    if (part.last_cost !== null) {
                        stock += ' · Última compra $' + part.last_cost.toFixed(2) + ' ' + part.last_currency + (part.last_supplier ? ' con ' + part.last_supplier : '') + (part.last_date ? ' (' + part.last_date + ')' : '');
                    }
                    info.appendChild(el('div', stock, 'font-size:.8rem; color:' + (part.stock > 0 ? '#166534' : '#6b7280') + ';'));
                    var actions = el('div', '', 'display:flex; gap:6px; flex-wrap:wrap; margin-top:6px;');
                    var use = el('button', 'Usar en la requisición');
                    use.type = 'button';
                    use.className = 'btn btn-primary';
                    use.style.cssText = 'width:auto; padding:3px 10px; font-size:.8rem;';
                    use.addEventListener('click', function () { useMaterial(part); });
                    actions.appendChild(use);
                    actions.appendChild(webLinks(part.part_number ? (part.brand ? part.brand + ' ' : '') + part.part_number : part.name));
                    info.appendChild(actions);
                    card.appendChild(info);
                    results.appendChild(card);
                });
            }

            function search() {
                var query = input.value.trim();
                web.innerHTML = '';
                if (query.length < 2) { results.innerHTML = ''; return; }
                web.appendChild(webLinks(query));
                var current = ++request;
                fetch(finder.dataset.url + '?q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } })
                    .then(function (response) { return response.json(); })
                    .then(function (data) { if (current === request) { render(data.parts, query); } })
                    .catch(function () { results.innerHTML = ''; results.appendChild(el('small', 'No se pudo buscar. Intenta de nuevo.', 'color:#b91c1c;')); });
            }

            input.addEventListener('input', function () {
                clearTimeout(timer);
                timer = setTimeout(search, 300);
            });
            input.addEventListener('keydown', function (event) {
                if (event.key === 'Enter') { event.preventDefault(); clearTimeout(timer); search(); }
            });
        })();
    </script>
@endpush
