@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-head">
        <div>
            <h2>Editar movimiento</h2>
            <p>Folio {{ $movement->id }} · Solo SuperAdmin</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-secondary" href="{{ route('movements.report', $movement) }}" target="_blank" rel="noopener" title="Muestra lo guardado; guarda tus cambios antes de abrirlo"><i class="bi bi-printer"></i> Reporte del movimiento</a>
        </div>
    </div>
    <form method="POST" action="{{ route('movements.update', $movement) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <section class="form-section">
        <h3><i class="bi bi-box-arrow-right"></i> Salida</h3>
        <div class="form-grid">
        <div>
            <label>Vehículo</label>
            <select class="searchable-select" name="vehicle_id" required>
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected(old('vehicle_id', $movement->vehicle_id)==$v->id)>{{ $v->identifier }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Conductor</label>
            <select class="searchable-select" name="driver_id" required>
                @foreach($drivers as $d)
                    <option value="{{ $d->id }}" @selected(old('driver_id', $movement->driver_id)==$d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Estado</label>
            <select name="status" required>
                @foreach(['open' => 'Abierto', 'closed' => 'Cerrado', 'cancelled' => 'Cancelado'] as $k=>$label)
                    <option value="{{ $k }}" @selected(old('status', $movement->status)===$k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label>Odómetro salida (km)</label>
            <input type="number" name="odometer_out" value="{{ old('odometer_out', $movement->odometer_out) }}" min="0" required>
        </div>
        <div>
            <label>Combustible salida</label>
            <div class="field-pair">
                <select name="fuel_out_base">
                    @php($baseOut = match(true){
                        $movement->fuel_out<=12 => 'reserve',
                        $movement->fuel_out>=87=> '1',
                        $movement->fuel_out>=62=> '3/4',
                        $movement->fuel_out>=37=> '1/2',
                        default => '1/4'
                    })
                    <option value="reserve" @selected(old('fuel_out_base', $baseOut)==='reserve')>Reserva</option>
                    <option value="1/4" @selected(old('fuel_out_base', $baseOut)==='1/4')>1/4</option>
                    <option value="1/2" @selected(old('fuel_out_base', $baseOut)==='1/2')>1/2</option>
                    <option value="3/4" @selected(old('fuel_out_base', $baseOut)==='3/4')>3/4</option>
                    <option value="1" @selected(old('fuel_out_base', $baseOut)==='1')>Lleno</option>
                </select>
                <select name="fuel_out_dir">
                    @php($dirOut = $movement->fuel_out%25===0 ? 'exact' : ($movement->fuel_out%25>0 && $movement->fuel_out%25<=12 ? 'above' : 'below'))
                    <option value="below" @selected(old('fuel_out_dir', $dirOut)==='below')>Abajo de</option>
                    <option value="exact" @selected(old('fuel_out_dir', $dirOut)==='exact')>Exacto</option>
                    <option value="above" @selected(old('fuel_out_dir', $dirOut)==='above')>Arriba de</option>
                </select>
            </div>
            <small class="form-hint">Se almacenará como porcentaje aproximado. Actual: {{ $movement->fuel_out }}%</small>
        </div>
        <div>
            <label>Fecha/Hora salida</label>
            <input type="datetime-local" name="departed_at" value="{{ old('departed_at', optional($movement->departed_at)->format('Y-m-d\TH:i')) }}" required>
        </div>
        <div style="grid-column: 1/-1;">
            <label>Destino</label>
            <input type="text" name="destination" value="{{ old('destination', $movement->destination) }}">
        </div>
        <div style="grid-column: 1/-1;">
            <label>Notas salida</label>
            <textarea name="notes_out">{{ old('notes_out', $movement->notes_out) }}</textarea>
        </div>
        <div style="grid-column: 1/-1;">
            <label for="material_without_pass">Material sin pase de salida</label>
            <input id="material_without_pass" type="text" name="material_without_pass" value="{{ old('material_without_pass', $movement->material_without_pass) }}" maxlength="255">
            <small class="form-hint">Vacío si no hubo. Cambiarlo aquí no envía aviso.</small>
        </div>
        </div>
        </section>

        <section class="form-section">
        <h3><i class="bi bi-camera"></i> Fotografías y pase de salida</h3>
        <div class="form-grid">
        @include('movements.partials.photo-picker', ['field' => 'photos_out', 'kind' => \App\Models\MovementPhoto::DEPARTURE,
            'title' => 'Fotografías de salida', 'hint' => 'Evidencia de cómo salió la unidad.'])
        @include('movements.partials.photo-picker', ['field' => 'photos_pass', 'kind' => \App\Models\MovementPhoto::PASS,
            'title' => 'Pase de salida', 'hint' => 'Foto de la nota escrita por Almacén y autorizada por Vigilancia.'])
        </div>
        </section>

        <section class="form-section">
        <h3><i class="bi bi-box-arrow-in-left"></i> Entrada</h3>
        <div class="form-grid">
        <div>
            <label>Odómetro entrada (km)</label>
            <input type="number" name="odometer_in" value="{{ old('odometer_in', $movement->odometer_in) }}" min="0">
        </div>
        <div>
            <label>Combustible entrada</label>
            <div class="field-pair">
                @php($baseIn = match(true){
                    ($movement->fuel_in ?? 0)<=12 => 'reserve',
                    ($movement->fuel_in??0)>=87=> '1',
                    ($movement->fuel_in??0)>=62=> '3/4',
                    ($movement->fuel_in??0)>=37=> '1/2',
                    default => '1/4'
                })
                <select name="fuel_in_base">
                    <option value="reserve" @selected(old('fuel_in_base', $baseIn)==='reserve')>Reserva</option>
                    <option value="1/4" @selected(old('fuel_in_base', $baseIn)==='1/4')>1/4</option>
                    <option value="1/2" @selected(old('fuel_in_base', $baseIn)==='1/2')>1/2</option>
                    <option value="3/4" @selected(old('fuel_in_base', $baseIn)==='3/4')>3/4</option>
                    <option value="1" @selected(old('fuel_in_base', $baseIn)==='1')>Lleno</option>
                </select>
                @php($dirIn = ($movement->fuel_in ?? 0)%25===0 ? 'exact' : (($movement->fuel_in ?? 0)%25>0 && ($movement->fuel_in ?? 0)%25<=12 ? 'above' : 'below'))
                <select name="fuel_in_dir">
                    <option value="below" @selected(old('fuel_in_dir', $dirIn)==='below')>Abajo de</option>
                    <option value="exact" @selected(old('fuel_in_dir', $dirIn)==='exact')>Exacto</option>
                    <option value="above" @selected(old('fuel_in_dir', $dirIn)==='above')>Arriba de</option>
                </select>
            </div>
            <small class="form-hint">Se almacenará como porcentaje aproximado. Actual: {{ $movement->fuel_in ?? '—' }}%</small>
        </div>
        <div>
            <label>Fecha/Hora entrada</label>
            <input type="datetime-local" name="arrived_at" value="{{ old('arrived_at', optional($movement->arrived_at)->format('Y-m-d\TH:i')) }}">
        </div>
        <div style="grid-column: 1/-1;">
            <label>Notas entrada</label>
            <textarea name="notes_in">{{ old('notes_in', $movement->notes_in) }}</textarea>
        </div>
        @include('movements.partials.photo-picker', ['field' => 'photos_in', 'kind' => \App\Models\MovementPhoto::ARRIVAL,
            'title' => 'Fotografías de entrada', 'hint' => 'Evidencia de cómo regresó la unidad.'])
        </div>
        </section>

        <div class="form-actions actions-stick">
            <a class="btn btn-secondary" href="{{ route('movements.index') }}">Cancelar</a>
            <button class="btn btn-primary" type="submit">Guardar Cambios</button>
        </div>
    </form>
</div>
<script>
    (function(){
        function makeSearchable(select){
            if(!select) return;
            var wrapper = document.createElement('div');
            wrapper.style.position = 'relative';
            wrapper.className = 'searchable-wrapper';

            var input = document.createElement('input');
            input.type = 'text';
            input.placeholder = 'Buscar...';
            input.className = 'searchable-input';
            input.autocomplete = 'off';

            var list = document.createElement('ul');
            list.className = 'searchable-list';
            list.style.position = 'fixed';
            list.style.zIndex = '3200';
            list.style.maxHeight = '160px';
            list.style.overflowY = 'auto';
            list.style.margin = '4px 0 0';
            list.style.padding = '0';
            list.style.listStyle = 'none';
            list.style.background = '#fff';
            list.style.border = '1px solid #ccc';
            list.style.boxShadow = '0 2px 6px rgba(0,0,0,.1)';
            list.hidden = true;

            var originalOptions = Array.from(select.options);

            function positionList(){
                var rect = input.getBoundingClientRect();
                list.style.left = rect.left + 'px';
                list.style.top = rect.bottom + 4 + 'px';
                list.style.width = rect.width + 'px';
            }

            function applyOption(opt){
                if(!opt) return;
                select.value = opt.value;
                input.value = opt.textContent;
                list.hidden = true;
                select.dispatchEvent(new Event('change', { bubbles: true }));
            }

            function render(filter){
                positionList();
                list.innerHTML = '';
                var term = (filter || '').toLowerCase().trim();
                originalOptions.forEach(function(opt, idx){
                    if(!opt.value) return;
                    var text = opt.textContent.trim();
                    if(term && !text.toLowerCase().includes(term)) return;
                    var li = document.createElement('li');
                    li.textContent = text;
                    li.dataset.value = opt.value;
                    li.style.padding = '6px 8px';
                    li.style.cursor = 'pointer';
                    li.addEventListener('mousedown', function(e){
                        e.preventDefault();
                        applyOption(opt);
                    });
                    list.appendChild(li);
                });
                list.hidden = list.children.length === 0;
            }

            input.addEventListener('focus', function(){
                input.select();
                render(input.value);
            });

            input.addEventListener('input', function(){
                render(this.value);
            });

            input.addEventListener('click', function(){
                render(this.value);
            });

            input.addEventListener('keydown', function(e){
                if(e.key !== 'Enter') return;
                e.preventDefault();
                var firstVisible = list.querySelector('li');
                if(firstVisible){
                    var match = originalOptions.find(function(opt){
                        return opt.value === firstVisible.dataset.value;
                    });
                    applyOption(match);
                }
            });

            document.addEventListener('click', function(e){
                if(!wrapper.contains(e.target) && !list.contains(e.target)){
                    list.hidden = true;
                }
            });

            window.addEventListener('resize', function(){
                if(!list.hidden) positionList();
            });

            window.addEventListener('scroll', function(){
                if(!list.hidden) positionList();
            }, true);

            select.parentNode.insertBefore(wrapper, select);
            wrapper.appendChild(input);
            document.body.appendChild(list);
            select.style.display = 'none';

            var selectedOpt = select.selectedOptions[0];
            if(selectedOpt){
                input.value = selectedOpt.textContent.trim();
            }
        }

        document.querySelectorAll('.searchable-select').forEach(makeSearchable);
        function toggleDirOnReserve(baseSelect, dirSelect){
            if(!baseSelect || !dirSelect) return;
            var sync = function(){
                var isReserve = baseSelect.value === 'reserve';
                dirSelect.disabled = isReserve;
                if(isReserve){
                    dirSelect.value = 'exact';
                }
            };
            baseSelect.addEventListener('change', sync);
            sync();
        }

        toggleDirOnReserve(
            document.querySelector('select[name=\"fuel_out_base\"]'),
            document.querySelector('select[name=\"fuel_out_dir\"]')
        );
        toggleDirOnReserve(
            document.querySelector('select[name=\"fuel_in_base\"]'),
            document.querySelector('select[name=\"fuel_in_dir\"]')
        );
        function validateSearchables(form){
            form.addEventListener('submit', function(e){
                var hasError = false;
                document.querySelectorAll('.searchable-wrapper').forEach(function(w){
                    var input = w.querySelector('.searchable-input');
                    var select = w.nextElementSibling;
                    if(!input || !select || select.tagName !== 'SELECT') return;
                    var options = Array.from(select.options).slice(1);
                    var term = input.value.trim().toLowerCase();
                    var match = options.some(function(o){
                        var text = o.textContent.toLowerCase();
                        return text.includes(term) || o.value === select.value;
                    });
                    var msg = w.querySelector('.searchable-error');
                    if(!msg){
                        msg = document.createElement('small');
                        msg.className = 'searchable-error';
                        msg.style.color = '#d33';
                        msg.style.display = 'block';
                        msg.style.marginTop = '4px';
                        w.appendChild(msg);
                    }
                    if(!match){
                        hasError = true;
                        msg.textContent = 'Los datos de vehículo o conductor no se encontraron en la lista.';
                    }else{
                        msg.textContent = '';
                    }
                });
                if(hasError){
                    e.preventDefault();
                }
            });
        }

        var form = document.querySelector('form');
        if(form) validateSearchables(form);
    })();
</script>
@endsection
